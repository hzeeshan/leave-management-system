from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from database import engine
import models
from routers import analytics
import time
import logging

# Configure logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# Wait for database to be ready
def wait_for_db():
    max_retries = 30
    retry_count = 0
    
    while retry_count < max_retries:
        try:
            # Try to create tables
            models.Base.metadata.create_all(bind=engine)
            logger.info("Database connection established successfully")
            break
        except Exception as e:
            retry_count += 1
            logger.warning(f"Database not ready, retrying... ({retry_count}/{max_retries}): {e}")
            time.sleep(2)
    
    if retry_count >= max_retries:
        logger.error("Could not connect to database after maximum retries")

# Initialize database
wait_for_db()

app = FastAPI(
    title="Leave Management Analytics API",
    description="Analytics and reporting service for Leave Management System",
    version="1.0.0"
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost:8000", "http://localhost:3000"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(analytics.router, prefix="/api", tags=["Analytics"])

@app.get("/")
async def root():
    return {"message": "Leave Management Analytics API", "status": "running"}

@app.get("/health")
async def health_check():
    try:
        # Test database connection
        from database import SessionLocal
        from sqlalchemy import text
        db = SessionLocal()
        db.execute(text("SELECT 1"))
        db.close()
        return {"status": "healthy", "service": "analytics-api", "database": "connected"}
    except Exception as e:
        return {"status": "unhealthy", "service": "analytics-api", "database": "disconnected", "error": str(e)}