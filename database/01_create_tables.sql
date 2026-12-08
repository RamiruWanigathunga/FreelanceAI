USE master;
GO

IF DB_ID('FreelanceAI') IS NOT NULL
BEGIN
    ALTER DATABASE FreelanceAI SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE FreelanceAI;
END
GO

-- We give the PHP app its own login instead of connecting as sa
IF NOT EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'group1project')
    CREATE LOGIN [group1project] WITH PASSWORD = N'NSBM@2026', CHECK_POLICY = OFF;
GO

CREATE DATABASE FreelanceAI;
GO

USE FreelanceAI;
GO

CREATE USER [group1project] FOR LOGIN [group1project];
ALTER ROLE db_owner ADD MEMBER [group1project];
GO

-- One account per person. Client and freelancer details sit in separate optional tables below
CREATE TABLE Users (
    UserID        INT IDENTITY(1,1) CONSTRAINT PK_Users PRIMARY KEY,
    Email         NVARCHAR(255) NOT NULL CONSTRAINT UQ_Users_Email UNIQUE,
    PasswordHash  NVARCHAR(255) NOT NULL,
    FullName      NVARCHAR(100) NOT NULL,
    IsAdmin       BIT NOT NULL CONSTRAINT DF_Users_IsAdmin DEFAULT 0,
    AccountStatus NVARCHAR(20) NOT NULL CONSTRAINT DF_Users_Status DEFAULT 'Active',
    CreatedAt     DATETIME2(0) NOT NULL CONSTRAINT DF_Users_CreatedAt DEFAULT SYSDATETIME(),
    CONSTRAINT CK_Users_Status CHECK (AccountStatus IN ('Active', 'Suspended')),
    CONSTRAINT CK_Users_Email CHECK (Email LIKE '%_@_%._%')
);

CREATE TABLE ClientProfiles (
    ClientID    INT IDENTITY(1,1) CONSTRAINT PK_ClientProfiles PRIMARY KEY,
    UserID      INT NOT NULL CONSTRAINT UQ_ClientProfiles_User UNIQUE
                CONSTRAINT FK_ClientProfiles_Users REFERENCES Users(UserID),
    DisplayName NVARCHAR(100) NOT NULL,
    Bio         NVARCHAR(1000) NULL,
    Website     NVARCHAR(255) NULL,
    CreatedAt   DATETIME2(0) NOT NULL CONSTRAINT DF_ClientProfiles_CreatedAt DEFAULT SYSDATETIME()
);

CREATE TABLE FreelancerProfiles (
    FreelancerID INT IDENTITY(1,1) CONSTRAINT PK_FreelancerProfiles PRIMARY KEY,
    UserID       INT NOT NULL CONSTRAINT UQ_FreelancerProfiles_User UNIQUE
                 CONSTRAINT FK_FreelancerProfiles_Users REFERENCES Users(UserID),
    Headline     NVARCHAR(150) NOT NULL,
    Bio          NVARCHAR(2000) NOT NULL,
    PortfolioUrl NVARCHAR(255) NULL,
    CreatedAt    DATETIME2(0) NOT NULL CONSTRAINT DF_FreelancerProfiles_CreatedAt DEFAULT SYSDATETIME()
);

CREATE TABLE Skills (
    SkillID   INT IDENTITY(1,1) CONSTRAINT PK_Skills PRIMARY KEY,
    SkillName NVARCHAR(80) NOT NULL CONSTRAINT UQ_Skills_Name UNIQUE,
    IsActive  BIT NOT NULL CONSTRAINT DF_Skills_IsActive DEFAULT 1
);

CREATE TABLE FreelancerSkills (
    FreelancerID INT NOT NULL CONSTRAINT FK_FreelancerSkills_Freelancers REFERENCES FreelancerProfiles(FreelancerID),
    SkillID      INT NOT NULL CONSTRAINT FK_FreelancerSkills_Skills REFERENCES Skills(SkillID),
    CONSTRAINT PK_FreelancerSkills PRIMARY KEY (FreelancerID, SkillID)
);

CREATE TABLE ServiceCategories (
    CategoryID   INT IDENTITY(1,1) CONSTRAINT PK_ServiceCategories PRIMARY KEY,
    CategoryName NVARCHAR(80) NOT NULL CONSTRAINT UQ_ServiceCategories_Name UNIQUE,
    IsActive     BIT NOT NULL CONSTRAINT DF_ServiceCategories_IsActive DEFAULT 1
);

CREATE TABLE Services (
    ServiceID    INT IDENTITY(1,1) CONSTRAINT PK_Services PRIMARY KEY,
    FreelancerID INT NOT NULL CONSTRAINT FK_Services_Freelancers REFERENCES FreelancerProfiles(FreelancerID),
    CategoryID   INT NOT NULL CONSTRAINT FK_Services_Categories REFERENCES ServiceCategories(CategoryID),
    Title        NVARCHAR(150) NOT NULL,
    Description  NVARCHAR(2000) NOT NULL,
    Price        DECIMAL(10,2) NOT NULL,
    DeliveryDays INT NOT NULL,
    IsActive     BIT NOT NULL CONSTRAINT DF_Services_IsActive DEFAULT 1,
    CreatedAt    DATETIME2(0) NOT NULL CONSTRAINT DF_Services_CreatedAt DEFAULT SYSDATETIME(),
    CONSTRAINT CK_Services_Price CHECK (Price > 0),
    CONSTRAINT CK_Services_Days CHECK (DeliveryDays BETWEEN 1 AND 365)
);

CREATE TABLE Projects (
    ProjectID   INT IDENTITY(1,1) CONSTRAINT PK_Projects PRIMARY KEY,
    ClientID    INT NOT NULL CONSTRAINT FK_Projects_Clients REFERENCES ClientProfiles(ClientID),
    Title       NVARCHAR(150) NOT NULL,
    Description NVARCHAR(4000) NOT NULL,
    BudgetMin   DECIMAL(10,2) NOT NULL,
    BudgetMax   DECIMAL(10,2) NOT NULL,
    ApplyBy     DATE NOT NULL,
    DueDate     DATE NOT NULL,
    Status      NVARCHAR(20) NOT NULL CONSTRAINT DF_Projects_Status DEFAULT 'Open',
    CreatedAt   DATETIME2(0) NOT NULL CONSTRAINT DF_Projects_CreatedAt DEFAULT SYSDATETIME(),
    CONSTRAINT CK_Projects_Budget CHECK (BudgetMin > 0 AND BudgetMin <= BudgetMax),
    CONSTRAINT CK_Projects_Dates CHECK (ApplyBy <= DueDate),
    CONSTRAINT CK_Projects_Status CHECK (Status IN ('Open', 'In Progress', 'Delivered', 'Completed', 'Cancelled'))
);

CREATE TABLE ProjectRequirements (
    RequirementID   INT IDENTITY(1,1) CONSTRAINT PK_ProjectRequirements PRIMARY KEY,
    ProjectID       INT NOT NULL CONSTRAINT FK_ProjectRequirements_Projects REFERENCES Projects(ProjectID),
    RequirementText NVARCHAR(500) NOT NULL
);

CREATE TABLE ProjectSkills (
    ProjectID INT NOT NULL CONSTRAINT FK_ProjectSkills_Projects REFERENCES Projects(ProjectID),
    SkillID   INT NOT NULL CONSTRAINT FK_ProjectSkills_Skills REFERENCES Skills(SkillID),
    CONSTRAINT PK_ProjectSkills PRIMARY KEY (ProjectID, SkillID)
);

CREATE TABLE Proposals (
    ProposalID   INT IDENTITY(1,1) CONSTRAINT PK_Proposals PRIMARY KEY,
    ProjectID    INT NOT NULL CONSTRAINT FK_Proposals_Projects REFERENCES Projects(ProjectID),
    FreelancerID INT NOT NULL CONSTRAINT FK_Proposals_Freelancers REFERENCES FreelancerProfiles(FreelancerID),
    Price        DECIMAL(10,2) NOT NULL,
    DeliveryDays INT NOT NULL,
    CoverLetter  NVARCHAR(2000) NOT NULL,
    Status       NVARCHAR(20) NOT NULL CONSTRAINT DF_Proposals_Status DEFAULT 'Submitted',
    SubmittedAt  DATETIME2(0) NOT NULL CONSTRAINT DF_Proposals_SubmittedAt DEFAULT SYSDATETIME(),
    CONSTRAINT CK_Proposals_Price CHECK (Price > 0),
    CONSTRAINT CK_Proposals_Days CHECK (DeliveryDays BETWEEN 1 AND 365),
    CONSTRAINT CK_Proposals_Status CHECK (Status IN ('Submitted', 'Accepted', 'Rejected', 'Withdrawn'))
);

-- Keep withdrawn/rejected proposals as history, but allow only one active proposal per freelancer per project
CREATE UNIQUE INDEX UX_Proposals_OneLive
    ON Proposals (ProjectID, FreelancerID)
    WHERE Status IN ('Submitted', 'Accepted');

-- UNIQUE on ProjectID guarantees a project only gets awarded once
CREATE TABLE Assignments (
    AssignmentID INT IDENTITY(1,1) CONSTRAINT PK_Assignments PRIMARY KEY,
    ProjectID    INT NOT NULL CONSTRAINT UQ_Assignments_Project UNIQUE
                 CONSTRAINT FK_Assignments_Projects REFERENCES Projects(ProjectID),
    ProposalID   INT NOT NULL CONSTRAINT UQ_Assignments_Proposal UNIQUE
                 CONSTRAINT FK_Assignments_Proposals REFERENCES Proposals(ProposalID),
    AgreedPrice  DECIMAL(10,2) NOT NULL,
    StartedAt    DATETIME2(0) NOT NULL CONSTRAINT DF_Assignments_StartedAt DEFAULT SYSDATETIME(),
    DeliveredAt  DATETIME2(0) NULL,
    CompletedAt  DATETIME2(0) NULL,
    CONSTRAINT CK_Assignments_Price CHECK (AgreedPrice > 0),
    CONSTRAINT CK_Assignments_Order CHECK (CompletedAt IS NULL OR DeliveredAt IS NOT NULL)
);

-- We copy title, price, and days at order time so later listing edits never change past orders
CREATE TABLE ServiceOrders (
    OrderID             INT IDENTITY(1,1) CONSTRAINT PK_ServiceOrders PRIMARY KEY,
    ServiceID           INT NOT NULL CONSTRAINT FK_ServiceOrders_Services REFERENCES Services(ServiceID),
    ClientID            INT NOT NULL CONSTRAINT FK_ServiceOrders_Clients REFERENCES ClientProfiles(ClientID),
    TitleAtOrder        NVARCHAR(150) NOT NULL,
    PriceAtOrder        DECIMAL(10,2) NOT NULL,
    DeliveryDaysAtOrder INT NOT NULL,
    Notes               NVARCHAR(1000) NULL,
    Status              NVARCHAR(20) NOT NULL CONSTRAINT DF_ServiceOrders_Status DEFAULT 'Pending',
    OrderedAt           DATETIME2(0) NOT NULL CONSTRAINT DF_ServiceOrders_OrderedAt DEFAULT SYSDATETIME(),
    StartedAt           DATETIME2(0) NULL,
    DeliveredAt         DATETIME2(0) NULL,
    CompletedAt         DATETIME2(0) NULL,
    CONSTRAINT CK_ServiceOrders_Price CHECK (PriceAtOrder > 0),
    CONSTRAINT CK_ServiceOrders_Status CHECK (Status IN ('Pending', 'In Progress', 'Delivered', 'Completed', 'Cancelled'))
);

-- A payment links to either a project assignment or a service order, never both
CREATE TABLE Payments (
    PaymentID    INT IDENTITY(1,1) CONSTRAINT PK_Payments PRIMARY KEY,
    AssignmentID INT NULL CONSTRAINT FK_Payments_Assignments REFERENCES Assignments(AssignmentID),
    OrderID      INT NULL CONSTRAINT FK_Payments_Orders REFERENCES ServiceOrders(OrderID),
    Amount       DECIMAL(10,2) NOT NULL,
    Status       NVARCHAR(20) NOT NULL CONSTRAINT DF_Payments_Status DEFAULT 'Pending',
    CreatedAt    DATETIME2(0) NOT NULL CONSTRAINT DF_Payments_CreatedAt DEFAULT SYSDATETIME(),
    PaidAt       DATETIME2(0) NULL,
    CONSTRAINT CK_Payments_Amount CHECK (Amount > 0),
    CONSTRAINT CK_Payments_Status CHECK (Status IN ('Pending', 'Paid', 'Failed')),
    CONSTRAINT CK_Payments_OneSource CHECK (
        (AssignmentID IS NOT NULL AND OrderID IS NULL) OR
        (AssignmentID IS NULL AND OrderID IS NOT NULL)
    )
);

CREATE UNIQUE INDEX UX_Payments_Assignment ON Payments (AssignmentID) WHERE AssignmentID IS NOT NULL;
CREATE UNIQUE INDEX UX_Payments_Order ON Payments (OrderID) WHERE OrderID IS NOT NULL;

CREATE TABLE Reviews (
    ReviewID     INT IDENTITY(1,1) CONSTRAINT PK_Reviews PRIMARY KEY,
    AssignmentID INT NULL CONSTRAINT FK_Reviews_Assignments REFERENCES Assignments(AssignmentID),
    OrderID      INT NULL CONSTRAINT FK_Reviews_Orders REFERENCES ServiceOrders(OrderID),
    ReviewerID   INT NOT NULL CONSTRAINT FK_Reviews_Reviewer REFERENCES Users(UserID),
    RevieweeID   INT NOT NULL CONSTRAINT FK_Reviews_Reviewee REFERENCES Users(UserID),
    Rating       TINYINT NOT NULL,
    Comment      NVARCHAR(1000) NULL,
    CreatedAt    DATETIME2(0) NOT NULL CONSTRAINT DF_Reviews_CreatedAt DEFAULT SYSDATETIME(),
    CONSTRAINT CK_Reviews_Rating CHECK (Rating BETWEEN 1 AND 5),
    CONSTRAINT CK_Reviews_NotSelf CHECK (ReviewerID <> RevieweeID),
    CONSTRAINT CK_Reviews_OneSource CHECK (
        (AssignmentID IS NOT NULL AND OrderID IS NULL) OR
        (AssignmentID IS NULL AND OrderID IS NOT NULL)
    )
);

CREATE UNIQUE INDEX UX_Reviews_Assignment ON Reviews (AssignmentID, ReviewerID) WHERE AssignmentID IS NOT NULL;
CREATE UNIQUE INDEX UX_Reviews_Order ON Reviews (OrderID, ReviewerID) WHERE OrderID IS NOT NULL;

CREATE TABLE Complaints (
    ComplaintID  INT IDENTITY(1,1) CONSTRAINT PK_Complaints PRIMARY KEY,
    RaisedBy     INT NOT NULL CONSTRAINT FK_Complaints_Users REFERENCES Users(UserID),
    AssignmentID INT NULL CONSTRAINT FK_Complaints_Assignments REFERENCES Assignments(AssignmentID),
    OrderID      INT NULL CONSTRAINT FK_Complaints_Orders REFERENCES ServiceOrders(OrderID),
    Subject      NVARCHAR(150) NOT NULL,
    Details      NVARCHAR(2000) NOT NULL,
    Status       NVARCHAR(20) NOT NULL CONSTRAINT DF_Complaints_Status DEFAULT 'Open',
    AdminNote    NVARCHAR(1000) NULL,
    CreatedAt    DATETIME2(0) NOT NULL CONSTRAINT DF_Complaints_CreatedAt DEFAULT SYSDATETIME(),
    ResolvedAt   DATETIME2(0) NULL,
    CONSTRAINT CK_Complaints_Status CHECK (Status IN ('Open', 'Resolved')),
    CONSTRAINT CK_Complaints_OneSource CHECK (
        (AssignmentID IS NOT NULL AND OrderID IS NULL) OR
        (AssignmentID IS NULL AND OrderID IS NOT NULL)
    )
);

-- Indexes for the foreign keys and filters we hit most often
CREATE INDEX IX_Projects_Status ON Projects (Status, ApplyBy);
CREATE INDEX IX_Proposals_Freelancer ON Proposals (FreelancerID);
CREATE INDEX IX_Services_Category ON Services (CategoryID) WHERE IsActive = 1;
CREATE INDEX IX_ServiceOrders_Client ON ServiceOrders (ClientID);
CREATE INDEX IX_Reviews_Reviewee ON Reviews (RevieweeID);
GO
