from sqlalchemy import Column, Integer, String, Date, DateTime, Text, Boolean, ForeignKey, Enum
from sqlalchemy.ext.declarative import declarative_base
from sqlalchemy.orm import relationship
from database import Base
import enum

class UserRole(enum.Enum):
    employee = "employee"
    moderator = "moderator"
    admin = "admin"

class LeaveStatus(enum.Enum):
    pending = "pending"
    approved = "approved"
    rejected = "rejected"
    cancelled = "cancelled"

class Department(Base):
    __tablename__ = "departments"

    id = Column(Integer, primary_key=True, index=True)
    name = Column(String(255), nullable=False)
    manager_id = Column(Integer, ForeignKey("users.id"), nullable=True)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)

    manager = relationship("User", foreign_keys=[manager_id], post_update=True)
    users = relationship("User", back_populates="department", foreign_keys="User.department_id")

class User(Base):
    __tablename__ = "users"

    id = Column(Integer, primary_key=True, index=True)
    name = Column(String(255), nullable=False)
    email = Column(String(255), unique=True, nullable=False)
    password = Column(String(255), nullable=True)
    role = Column(Enum(UserRole), default=UserRole.employee)
    department_id = Column(Integer, ForeignKey("departments.id"), nullable=True)
    manager_id = Column(Integer, ForeignKey("users.id"), nullable=True)
    google_id = Column(String(255), nullable=True, unique=True)
    avatar = Column(String(255), nullable=True)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)

    department = relationship("Department", back_populates="users", foreign_keys=[department_id])
    manager = relationship("User", remote_side=[id], foreign_keys=[manager_id])
    subordinates = relationship("User", remote_side=[manager_id])
    leave_requests = relationship("LeaveRequest", back_populates="user", foreign_keys="LeaveRequest.user_id")
    approved_requests = relationship("LeaveRequest", back_populates="approver", foreign_keys="LeaveRequest.approved_by")

class LeaveTypeModel(Base):
    __tablename__ = "leave_types"

    id = Column(Integer, primary_key=True, index=True)
    name = Column(String(255), nullable=False)
    code = Column(String(10), nullable=False)
    description = Column(Text)
    max_days_per_year = Column(Integer, default=0)
    requires_approval = Column(Boolean, default=True)
    is_active = Column(Boolean, default=True)
    color = Column(String(7), default="#3b82f6")
    created_at = Column(DateTime)
    updated_at = Column(DateTime)

    leave_requests = relationship("LeaveRequest", back_populates="leave_type")

class LeaveRequest(Base):
    __tablename__ = "leave_requests"

    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey("users.id"), nullable=False)
    leave_type_id = Column(Integer, ForeignKey("leave_types.id"), nullable=False)
    start_date = Column(Date, nullable=False)
    end_date = Column(Date, nullable=False)
    days_requested = Column(Integer, nullable=False)
    reason = Column(Text, nullable=True)
    status = Column(Enum(LeaveStatus), default=LeaveStatus.pending)
    approved_by = Column(Integer, ForeignKey("users.id"), nullable=True)
    approved_at = Column(DateTime, nullable=True)
    approval_notes = Column(Text, nullable=True)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)

    user = relationship("User", back_populates="leave_requests", foreign_keys=[user_id])
    approver = relationship("User", back_populates="approved_requests", foreign_keys=[approved_by])
    leave_type = relationship("LeaveTypeModel", back_populates="leave_requests")