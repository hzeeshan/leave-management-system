from fastapi import APIRouter, Depends, HTTPException, Query
from fastapi.responses import StreamingResponse
from sqlalchemy.orm import Session
from sqlalchemy import func, extract, and_, or_, case
from database import get_db
from models import User, LeaveRequest, Department, LeaveTypeModel, LeaveStatus, UserRole
from pydantic import BaseModel
from datetime import datetime, date
from typing import List, Optional, Dict, Any
import calendar
import csv
import io
import logging

logger = logging.getLogger(__name__)
router = APIRouter()

# Response Models
class OverviewStatsResponse(BaseModel):
    total_employees: int
    total_requests: int
    pending_requests: int
    approved_requests: int
    rejected_requests: int
    total_days_taken: int
    vacation_days: int
    sick_days: int
    personal_days: int

class LeaveTypeBreakdownResponse(BaseModel):
    type: str
    total_requests: int
    approved_requests: int
    total_days: int
    percentage_of_total: float

class MonthlyTrendResponse(BaseModel):
    month: int
    month_name: str
    year: int
    total_requests: int
    approved_requests: int
    pending_requests: int
    rejected_requests: int
    total_days: int

# Analytics Endpoints
@router.get("/v1/analytics/overview", response_model=OverviewStatsResponse)
async def get_overview_analytics(
    year: Optional[int] = Query(None, description="Year for analytics (default: current year)"),
    db: Session = Depends(get_db)
):
    """Get overall leave statistics overview"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Total active employees
        total_employees = db.query(User).filter(
            User.role.in_([UserRole.employee, UserRole.moderator])
        ).count()
        
        # Base query for leave requests in the year
        base_query = db.query(LeaveRequest).filter(
            extract('year', LeaveRequest.start_date) == year
        )
        
        # Request counts by status
        total_requests = base_query.count()
        pending_requests = base_query.filter(LeaveRequest.status == LeaveStatus.pending).count()
        approved_requests = base_query.filter(LeaveRequest.status == LeaveStatus.approved).count()
        rejected_requests = base_query.filter(LeaveRequest.status == LeaveStatus.rejected).count()
        
        # Days taken (only approved)
        total_days_taken = db.query(func.sum(LeaveRequest.days_requested)).filter(
            and_(
                LeaveRequest.status == LeaveStatus.approved,
                extract('year', LeaveRequest.start_date) == year
            )
        ).scalar() or 0
        
        # Get days by leave type using join
        approved_with_type = db.query(
            LeaveTypeModel.code,
            func.sum(LeaveRequest.days_requested).label('days')
        ).join(LeaveRequest).filter(
            and_(
                LeaveRequest.status == LeaveStatus.approved,
                extract('year', LeaveRequest.start_date) == year
            )
        ).group_by(LeaveTypeModel.code).all()
        
        # Map leave type codes to days
        type_days = {item.code: int(item.days or 0) for item in approved_with_type}
        vacation_days = type_days.get('AL', 0)
        sick_days = type_days.get('SL', 0)
        personal_days = type_days.get('PL', 0)
        
        return OverviewStatsResponse(
            total_employees=total_employees,
            total_requests=total_requests,
            pending_requests=pending_requests,
            approved_requests=approved_requests,
            rejected_requests=rejected_requests,
            total_days_taken=int(total_days_taken),
            vacation_days=vacation_days,
            sick_days=sick_days,
            personal_days=personal_days
        )
    
    except Exception as e:
        logger.error(f"Error in get_overview_analytics: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/analytics/leave-types", response_model=List[LeaveTypeBreakdownResponse])
async def get_leave_type_breakdown(
    year: Optional[int] = Query(None, description="Year for breakdown"),
    db: Session = Depends(get_db)
):
    """Get leave type breakdown and analysis"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Get total approved requests for percentage calculation
        total_approved = db.query(LeaveRequest).filter(
            LeaveRequest.status == LeaveStatus.approved,
            extract('year', LeaveRequest.start_date) == year
        ).count()
        
        # Get stats by leave type
        type_stats = db.query(
            LeaveTypeModel.name,
            func.count(LeaveRequest.id).label('total_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, 1), else_=0)).label('approved_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, LeaveRequest.days_requested), else_=0)).label('total_days')
        ).join(LeaveRequest).filter(
            extract('year', LeaveRequest.start_date) == year
        ).group_by(LeaveTypeModel.name).all()
        
        result = []
        for stat in type_stats:
            approved_count = int(stat.approved_requests or 0)
            percentage = (approved_count / total_approved * 100) if total_approved > 0 else 0
            result.append(LeaveTypeBreakdownResponse(
                type=stat.name.lower().replace(' leave', ''),
                total_requests=int(stat.total_requests or 0),
                approved_requests=approved_count,
                total_days=int(stat.total_days or 0),
                percentage_of_total=round(percentage, 2)
            ))
        
        return result
    
    except Exception as e:
        logger.error(f"Error in get_leave_type_breakdown: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/analytics/trends/monthly", response_model=List[MonthlyTrendResponse])
async def get_monthly_trends(
    year: Optional[int] = Query(None, description="Year for trends"),
    db: Session = Depends(get_db)
):
    """Get monthly leave trends"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Get monthly aggregated data
        monthly_stats = db.query(
            extract('month', LeaveRequest.start_date).label('month'),
            func.count(LeaveRequest.id).label('total_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, 1), else_=0)).label('approved_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.pending, 1), else_=0)).label('pending_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.rejected, 1), else_=0)).label('rejected_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, LeaveRequest.days_requested), else_=0)).label('total_days')
        ).filter(
            extract('year', LeaveRequest.start_date) == year
        ).group_by(
            extract('month', LeaveRequest.start_date)
        ).order_by(
            extract('month', LeaveRequest.start_date)
        ).all()
        
        result = []
        for stat in monthly_stats:
            month_num = int(stat.month)
            result.append(MonthlyTrendResponse(
                month=month_num,
                month_name=calendar.month_name[month_num],
                year=year,
                total_requests=int(stat.total_requests or 0),
                approved_requests=int(stat.approved_requests or 0),
                pending_requests=int(stat.pending_requests or 0),
                rejected_requests=int(stat.rejected_requests or 0),
                total_days=int(stat.total_days or 0)
            ))
        
        return result
    
    except Exception as e:
        logger.error(f"Error in get_monthly_trends: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/analytics/peak-periods")
async def get_peak_periods(
    year: Optional[int] = Query(None, description="Year for analysis"),
    db: Session = Depends(get_db)
):
    """Get insights on peak leave periods"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Peak months
        monthly_counts = db.query(
            extract('month', LeaveRequest.start_date).label('month'),
            func.count(LeaveRequest.id).label('count')
        ).filter(
            LeaveRequest.status == LeaveStatus.approved,
            extract('year', LeaveRequest.start_date) == year
        ).group_by(extract('month', LeaveRequest.start_date)).order_by(func.count(LeaveRequest.id).desc()).limit(3).all()
        
        peak_months = [
            {
                "month": int(row.month),
                "month_name": calendar.month_name[int(row.month)],
                "request_count": int(row.count)
            }
            for row in monthly_counts
        ]
        
        # Seasonal insights
        seasonal_stats = db.query(
            case(
                (extract('month', LeaveRequest.start_date).in_([12, 1, 2]), 'Winter'),
                (extract('month', LeaveRequest.start_date).in_([3, 4, 5]), 'Spring'),
                (extract('month', LeaveRequest.start_date).in_([6, 7, 8]), 'Summer'),
                (extract('month', LeaveRequest.start_date).in_([9, 10, 11]), 'Fall'),
                else_='Unknown'
            ).label('season'),
            func.count(LeaveRequest.id).label('count')
        ).filter(
            LeaveRequest.status == LeaveStatus.approved,
            extract('year', LeaveRequest.start_date) == year
        ).group_by(
            case(
                (extract('month', LeaveRequest.start_date).in_([12, 1, 2]), 'Winter'),
                (extract('month', LeaveRequest.start_date).in_([3, 4, 5]), 'Spring'),
                (extract('month', LeaveRequest.start_date).in_([6, 7, 8]), 'Summer'),
                (extract('month', LeaveRequest.start_date).in_([9, 10, 11]), 'Fall'),
                else_='Unknown'
            )
        ).all()
        
        seasonal_insights = {
            row.season: {
                "request_count": int(row.count),
                "average_days": 0.0  # Simplified for now
            }
            for row in seasonal_stats
        }
        
        return {
            "peak_months": peak_months,
            "peak_days_of_week": [],  # Simplified for now
            "seasonal_insights": seasonal_insights
        }
    
    except Exception as e:
        logger.error(f"Error in get_peak_periods: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/reports/export/csv")
async def export_leave_data_csv(
    year: Optional[int] = Query(None, description="Year to export"),
    db: Session = Depends(get_db)
):
    """Export leave data as CSV"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Build query with proper joins
        results = db.query(
            LeaveRequest.id,
            User.name.label('employee_name'),
            Department.name.label('department'),
            LeaveTypeModel.name.label('leave_type'),
            LeaveRequest.start_date,
            LeaveRequest.end_date,
            LeaveRequest.days_requested,
            LeaveRequest.status,
            LeaveRequest.reason,
            LeaveRequest.created_at
        ).join(User, LeaveRequest.user_id == User.id)\
         .join(LeaveTypeModel, LeaveRequest.leave_type_id == LeaveTypeModel.id)\
         .outerjoin(Department, User.department_id == Department.id)\
         .filter(extract('year', LeaveRequest.start_date) == year)\
         .order_by(LeaveRequest.created_at.desc()).all()
        
        # Generate CSV
        output = io.StringIO()
        writer = csv.writer(output)
        
        # Header
        writer.writerow([
            'Request ID', 'Employee Name', 'Department', 'Leave Type',
            'Start Date', 'End Date', 'Days Requested', 'Status', 'Reason', 'Created At'
        ])
        
        # Data rows
        for row in results:
            writer.writerow([
                row.id, row.employee_name, row.department or 'N/A', row.leave_type,
                row.start_date, row.end_date, row.days_requested,
                row.status.value if row.status else 'N/A', row.reason or '', row.created_at
            ])
        
        output.seek(0)
        
        response = StreamingResponse(
            io.BytesIO(output.getvalue().encode('utf-8')), 
            media_type='text/csv',
            headers={"Content-Disposition": f"attachment; filename=leave_data_{year}.csv"}
        )
        
        return response
    
    except Exception as e:
        logger.error(f"Error in export_leave_data_csv: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/reports/monthly/{year}/{month}")
async def get_monthly_report(
    year: int,
    month: int,
    db: Session = Depends(get_db)
):
    """Get comprehensive monthly report"""
    try:
        if not (1 <= month <= 12):
            raise HTTPException(status_code=400, detail="Month must be between 1 and 12")
        
        # Base query for the month
        base_query = db.query(LeaveRequest).filter(
            extract('year', LeaveRequest.start_date) == year,
            extract('month', LeaveRequest.start_date) == month
        )
        
        # Summary stats
        total_requests = base_query.count()
        approved_requests = base_query.filter(LeaveRequest.status == LeaveStatus.approved).count()
        pending_requests = base_query.filter(LeaveRequest.status == LeaveStatus.pending).count()
        rejected_requests = base_query.filter(LeaveRequest.status == LeaveStatus.rejected).count()
        
        return {
            "month": month,
            "month_name": calendar.month_name[month],
            "year": year,
            "summary": {
                "total_requests": total_requests,
                "approved_requests": approved_requests,
                "pending_requests": pending_requests,
                "rejected_requests": rejected_requests
            }
        }
    
    except Exception as e:
        logger.error(f"Error in get_monthly_report: {e}")
        raise HTTPException(status_code=500, detail=str(e))