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

class DepartmentStatsResponse(BaseModel):
    department_id: int
    department_name: str
    total_employees: int
    total_requests: int
    approved_requests: int
    pending_requests: int
    total_days_taken: int
    average_days_per_employee: float

class MonthlyTrendResponse(BaseModel):
    month: int
    month_name: str
    year: int
    total_requests: int
    approved_requests: int
    pending_requests: int
    rejected_requests: int
    total_days: int
    vacation_days: int
    sick_days: int
    personal_days: int

class UserSummaryResponse(BaseModel):
    user_id: int
    user_name: str
    department: Optional[str]
    role: str
    total_requests: int
    approved_requests: int
    pending_requests: int
    rejected_requests: int
    vacation_used: int
    sick_used: int
    personal_used: int
    vacation_remaining: int
    sick_remaining: int
    personal_remaining: int

class LeaveTypeBreakdownResponse(BaseModel):
    type: str
    total_requests: int
    approved_requests: int
    total_days: int
    percentage_of_total: float

class PeakPeriodsResponse(BaseModel):
    peak_months: List[Dict[str, Any]]
    peak_days_of_week: List[Dict[str, Any]]
    seasonal_insights: Dict[str, Any]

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
        
        # Days taken by type (only approved)
        approved_query = base_query.filter(LeaveRequest.status == LeaveStatus.approved)
        
        total_days_taken = db.query(func.sum(LeaveRequest.days_requested)).filter(
            and_(
                LeaveRequest.status == LeaveStatus.approved,
                extract('year', LeaveRequest.start_date) == year
            )
        ).scalar() or 0
        
        # Get days by leave type using join
        vacation_days = approved_query.join(LeaveTypeModel).filter(
            LeaveTypeModel.code == 'AL'
        ).with_entities(func.sum(LeaveRequest.days_requested)).scalar() or 0
        
        sick_days = approved_query.join(LeaveTypeModel).filter(
            LeaveTypeModel.code == 'SL'
        ).with_entities(func.sum(LeaveRequest.days_requested)).scalar() or 0
        
        personal_days = approved_query.join(LeaveTypeModel).filter(
            LeaveTypeModel.code == 'PL'
        ).with_entities(func.sum(LeaveRequest.days_requested)).scalar() or 0
        
        return OverviewStatsResponse(
            total_employees=total_employees,
            total_requests=total_requests,
            pending_requests=pending_requests,
            approved_requests=approved_requests,
            rejected_requests=rejected_requests,
            total_days_taken=int(total_days_taken),
            vacation_days=int(vacation_days),
            sick_days=int(sick_days),
            personal_days=int(personal_days)
        )
    
    except Exception as e:
        logger.error(f"Error in get_overview_analytics: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/analytics/department/{dept_id}", response_model=DepartmentStatsResponse)
async def get_department_analytics(
    dept_id: int,
    year: Optional[int] = Query(None, description="Year for analytics"),
    db: Session = Depends(get_db)
):
    """Get department-specific statistics"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Get department info
        department = db.query(Department).filter(Department.id == dept_id).first()
        if not department:
            raise HTTPException(status_code=404, detail="Department not found")
        
        # Employee count in department
        total_employees = db.query(User).filter(
            User.department_id == dept_id,
            User.role.in_([UserRole.employee, UserRole.moderator])
        ).count()
        
        # Leave requests from department employees
        dept_requests = db.query(LeaveRequest).join(User).filter(
            User.department_id == dept_id,
            extract('year', LeaveRequest.start_date) == year
        )
        
        total_requests = dept_requests.count()
        approved_requests = dept_requests.filter(LeaveRequest.status == LeaveStatus.approved).count()
        pending_requests = dept_requests.filter(LeaveRequest.status == LeaveStatus.pending).count()
        
        # Total days taken by department
        total_days_taken = dept_requests.filter(
            LeaveRequest.status == LeaveStatus.approved
        ).with_entities(func.sum(LeaveRequest.days_count)).scalar() or 0
        
        average_days_per_employee = (total_days_taken / total_employees) if total_employees > 0 else 0
        
        return DepartmentStatsResponse(
            department_id=dept_id,
            department_name=department.name,
            total_employees=total_employees,
            total_requests=total_requests,
            approved_requests=approved_requests,
            pending_requests=pending_requests,
            total_days_taken=int(total_days_taken),
            average_days_per_employee=round(average_days_per_employee, 2)
        )
    
    except Exception as e:
        logger.error(f"Error in get_department_analytics: {e}")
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
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, LeaveRequest.days_count), else_=0)).label('total_days'),
            func.sum(case((and_(LeaveRequest.status == LeaveStatus.approved, LeaveRequest.type == LeaveType.vacation), LeaveRequest.days_count), else_=0)).label('vacation_days'),
            func.sum(case((and_(LeaveRequest.status == LeaveStatus.approved, LeaveRequest.type == LeaveType.sick), LeaveRequest.days_count), else_=0)).label('sick_days'),
            func.sum(case((and_(LeaveRequest.status == LeaveStatus.approved, LeaveRequest.type == LeaveType.personal), LeaveRequest.days_count), else_=0)).label('personal_days')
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
                total_days=int(stat.total_days or 0),
                vacation_days=int(stat.vacation_days or 0),
                sick_days=int(stat.sick_days or 0),
                personal_days=int(stat.personal_days or 0)
            ))
        
        return result
    
    except Exception as e:
        logger.error(f"Error in get_monthly_trends: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/analytics/user/{user_id}/summary", response_model=UserSummaryResponse)
async def get_user_summary(
    user_id: int,
    year: Optional[int] = Query(None, description="Year for user summary"),
    db: Session = Depends(get_db)
):
    """Get individual user leave summary"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Get user info
        user = db.query(User).filter(User.id == user_id).first()
        if not user:
            raise HTTPException(status_code=404, detail="User not found")
        
        # User leave requests for the year
        user_requests = db.query(LeaveRequest).filter(
            LeaveRequest.user_id == user_id,
            extract('year', LeaveRequest.start_date) == year
        )
        
        # Request counts by status
        total_requests = user_requests.count()
        approved_requests = user_requests.filter(LeaveRequest.status == LeaveStatus.approved).count()
        pending_requests = user_requests.filter(LeaveRequest.status == LeaveStatus.pending).count()
        rejected_requests = user_requests.filter(LeaveRequest.status == LeaveStatus.rejected).count()
        
        # Days used by type (approved only)
        approved_query = user_requests.filter(LeaveRequest.status == LeaveStatus.approved)
        vacation_used = approved_query.filter(LeaveRequest.type == LeaveType.vacation).with_entities(func.sum(LeaveRequest.days_count)).scalar() or 0
        sick_used = approved_query.filter(LeaveRequest.type == LeaveType.sick).with_entities(func.sum(LeaveRequest.days_count)).scalar() or 0
        personal_used = approved_query.filter(LeaveRequest.type == LeaveType.personal).with_entities(func.sum(LeaveRequest.days_count)).scalar() or 0
        
        # Calculate remaining days (assuming standard allowances)
        vacation_remaining = max(0, 25 - vacation_used)
        sick_remaining = max(0, 10 - sick_used)
        personal_remaining = max(0, 5 - personal_used)
        
        return UserSummaryResponse(
            user_id=user.id,
            user_name=user.name,
            department=user.department.name if user.department else None,
            role=user.role.value,
            total_requests=total_requests,
            approved_requests=approved_requests,
            pending_requests=pending_requests,
            rejected_requests=rejected_requests,
            vacation_used=int(vacation_used),
            sick_used=int(sick_used),
            personal_used=int(personal_used),
            vacation_remaining=vacation_remaining,
            sick_remaining=sick_remaining,
            personal_remaining=personal_remaining
        )
    
    except Exception as e:
        logger.error(f"Error in get_user_summary: {e}")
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
            LeaveRequest.type,
            func.count(LeaveRequest.id).label('total_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, 1), else_=0)).label('approved_requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, LeaveRequest.days_count), else_=0)).label('total_days')
        ).filter(
            extract('year', LeaveRequest.start_date) == year
        ).group_by(LeaveRequest.type).all()
        
        result = []
        for stat in type_stats:
            percentage = (int(stat.approved_requests or 0) / total_approved * 100) if total_approved > 0 else 0
            result.append(LeaveTypeBreakdownResponse(
                type=stat.type.value,
                total_requests=int(stat.total_requests or 0),
                approved_requests=int(stat.approved_requests or 0),
                total_days=int(stat.total_days or 0),
                percentage_of_total=round(percentage, 2)
            ))
        
        return result
    
    except Exception as e:
        logger.error(f"Error in get_leave_type_breakdown: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.get("/v1/analytics/peak-periods", response_model=PeakPeriodsResponse)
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
        
        # Peak days of week (using extract dow - day of week)
        dow_counts = db.query(
            extract('dow', LeaveRequest.start_date).label('dow'),
            func.count(LeaveRequest.id).label('count')
        ).filter(
            LeaveRequest.status == LeaveStatus.approved,
            extract('year', LeaveRequest.start_date) == year
        ).group_by(extract('dow', LeaveRequest.start_date)).order_by(func.count(LeaveRequest.id).desc()).all()
        
        dow_names = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
        peak_days_of_week = [
            {
                "day_of_week": dow_names[int(row.dow)],
                "request_count": int(row.count)
            }
            for row in dow_counts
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
            func.count(LeaveRequest.id).label('count'),
            func.avg(LeaveRequest.days_count).label('avg_days')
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
                "average_days": round(float(row.avg_days or 0), 2)
            }
            for row in seasonal_stats
        }
        
        return PeakPeriodsResponse(
            peak_months=peak_months,
            peak_days_of_week=peak_days_of_week,
            seasonal_insights=seasonal_insights
        )
    
    except Exception as e:
        logger.error(f"Error in get_peak_periods: {e}")
        raise HTTPException(status_code=500, detail=str(e))

# Reporting Endpoints
@router.get("/v1/reports/export/csv")
async def export_leave_data_csv(
    year: Optional[int] = Query(None, description="Year to export"),
    department_id: Optional[int] = Query(None, description="Department ID filter"),
    status: Optional[str] = Query(None, description="Status filter"),
    db: Session = Depends(get_db)
):
    """Export leave data as CSV"""
    try:
        if year is None:
            year = datetime.now().year
        
        # Build query
        query = db.query(
            LeaveRequest.id,
            User.name.label('employee_name'),
            Department.name.label('department'),
            LeaveRequest.type,
            LeaveRequest.start_date,
            LeaveRequest.end_date,
            LeaveRequest.days_count,
            LeaveRequest.status,
            LeaveRequest.reason,
            func.coalesce(User.name, 'N/A').label('approved_by'),
            LeaveRequest.approved_at,
            LeaveRequest.comments,
            LeaveRequest.created_at
        ).join(User, LeaveRequest.user_id == User.id)\
         .outerjoin(Department, User.department_id == Department.id)\
         .outerjoin(User.approved_requests)\
         .filter(extract('year', LeaveRequest.start_date) == year)
        
        if department_id:
            query = query.filter(User.department_id == department_id)
        
        if status:
            query = query.filter(LeaveRequest.status == status)
        
        results = query.order_by(LeaveRequest.created_at.desc()).all()
        
        # Generate CSV
        output = io.StringIO()
        writer = csv.writer(output)
        
        # Header
        writer.writerow([
            'Request ID', 'Employee Name', 'Department', 'Leave Type',
            'Start Date', 'End Date', 'Days Count', 'Status', 'Reason',
            'Approved By', 'Approved At', 'Comments', 'Created At'
        ])
        
        # Data rows
        for row in results:
            writer.writerow([
                row.id, row.employee_name, row.department or 'N/A', 
                row.type.value if row.type else 'N/A',
                row.start_date, row.end_date, row.days_count,
                row.status.value if row.status else 'N/A', row.reason,
                row.approved_by, row.approved_at, row.comments, row.created_at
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
        
        # Days by type
        approved_query = base_query.filter(LeaveRequest.status == LeaveStatus.approved)
        vacation_days = approved_query.filter(LeaveRequest.type == LeaveType.vacation).with_entities(func.sum(LeaveRequest.days_count)).scalar() or 0
        sick_days = approved_query.filter(LeaveRequest.type == LeaveType.sick).with_entities(func.sum(LeaveRequest.days_count)).scalar() or 0
        personal_days = approved_query.filter(LeaveRequest.type == LeaveType.personal).with_entities(func.sum(LeaveRequest.days_count)).scalar() or 0
        
        # Department breakdown
        dept_stats = db.query(
            Department.name,
            func.count(LeaveRequest.id).label('requests'),
            func.sum(case((LeaveRequest.status == LeaveStatus.approved, LeaveRequest.days_count), else_=0)).label('days_taken')
        ).join(User, LeaveRequest.user_id == User.id)\
         .join(Department, User.department_id == Department.id)\
         .filter(
            extract('year', LeaveRequest.start_date) == year,
            extract('month', LeaveRequest.start_date) == month
         ).group_by(Department.name).all()
        
        department_breakdown = [
            {
                "department": dept.name,
                "total_requests": int(dept.requests),
                "total_days_taken": int(dept.days_taken or 0)
            }
            for dept in dept_stats
        ]
        
        return {
            "month": month,
            "month_name": calendar.month_name[month],
            "year": year,
            "summary": {
                "total_requests": total_requests,
                "approved_requests": approved_requests,
                "pending_requests": pending_requests,
                "rejected_requests": rejected_requests,
                "vacation_days": int(vacation_days),
                "sick_days": int(sick_days),
                "personal_days": int(personal_days),
                "total_days_taken": int(vacation_days + sick_days + personal_days)
            },
            "department_breakdown": department_breakdown
        }
    
    except Exception as e:
        logger.error(f"Error in get_monthly_report: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.post("/v1/reports/custom")
async def generate_custom_report(
    start_date: date = Query(..., description="Start date for report"),
    end_date: date = Query(..., description="End date for report"),
    department_ids: Optional[List[int]] = Query(None, description="Department IDs to include"),
    user_ids: Optional[List[int]] = Query(None, description="User IDs to include"),
    leave_types: Optional[List[str]] = Query(None, description="Leave types to include"),
    statuses: Optional[List[str]] = Query(None, description="Statuses to include"),
    db: Session = Depends(get_db)
):
    """Generate custom date range reports"""
    try:
        # Validate date range
        if start_date > end_date:
            raise HTTPException(status_code=400, detail="Start date must be before end date")
        
        # Build base query
        query = db.query(LeaveRequest).join(User).filter(
            LeaveRequest.start_date >= start_date,
            LeaveRequest.end_date <= end_date
        )
        
        # Apply filters
        if department_ids:
            query = query.filter(User.department_id.in_(department_ids))
        
        if user_ids:
            query = query.filter(User.id.in_(user_ids))
        
        if leave_types:
            query = query.filter(LeaveRequest.type.in_(leave_types))
        
        if statuses:
            query = query.filter(LeaveRequest.status.in_(statuses))
        
        # Get results
        requests = query.all()
        
        # Calculate summary
        total_requests = len(requests)
        approved_requests = len([r for r in requests if r.status == LeaveStatus.approved])
        total_days = sum(r.days_count for r in requests if r.status == LeaveStatus.approved)
        
        # Group by type
        type_breakdown = {}
        for request in requests:
            type_name = request.type.value
            if type_name not in type_breakdown:
                type_breakdown[type_name] = {"count": 0, "days": 0}
            type_breakdown[type_name]["count"] += 1
            if request.status == LeaveStatus.approved:
                type_breakdown[type_name]["days"] += request.days_count
        
        # Group by status
        status_breakdown = {}
        for request in requests:
            status_name = request.status.value
            if status_name not in status_breakdown:
                status_breakdown[status_name] = 0
            status_breakdown[status_name] += 1
        
        return {
            "date_range": {
                "start_date": start_date,
                "end_date": end_date
            },
            "filters_applied": {
                "department_ids": department_ids,
                "user_ids": user_ids,
                "leave_types": leave_types,
                "statuses": statuses
            },
            "summary": {
                "total_requests": total_requests,
                "approved_requests": approved_requests,
                "total_days_approved": total_days
            },
            "breakdown_by_type": type_breakdown,
            "breakdown_by_status": status_breakdown,
            "detailed_requests": [
                {
                    "id": r.id,
                    "employee": r.user.name,
                    "type": r.type.value,
                    "start_date": r.start_date,
                    "end_date": r.end_date,
                    "days": r.days_count,
                    "status": r.status.value,
                    "created_at": r.created_at
                }
                for r in requests
            ]
        }
    
    except Exception as e:
        logger.error(f"Error in generate_custom_report: {e}")
        raise HTTPException(status_code=500, detail=str(e))