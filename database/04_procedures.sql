USE FreelanceAI;
GO

-- Errors 50001+ are our user-facing validation messages that PHP displays directly
CREATE OR ALTER PROCEDURE sp_CreateProject
    @UserID       INT,
    @Title        NVARCHAR(150),
    @Description  NVARCHAR(4000),
    @BudgetMin    DECIMAL(10,2),
    @BudgetMax    DECIMAL(10,2),
    @ApplyBy      DATE,
    @DueDate      DATE,
    @Requirements NVARCHAR(MAX),
    @SkillIDs     NVARCHAR(500)
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @ClientID INT = (
        SELECT c.ClientID
        FROM ClientProfiles c
        JOIN Users u ON u.UserID = c.UserID
        WHERE c.UserID = @UserID AND u.AccountStatus = 'Active'
    );

    IF @ClientID IS NULL
        THROW 50001, 'You need an active client profile to post a project.', 1;
    IF @ApplyBy < CAST(GETDATE() AS DATE)
        THROW 50002, 'The proposal deadline cannot be in the past.', 1;
    IF NOT EXISTS (SELECT 1 FROM STRING_SPLIT(@SkillIDs, ',') WHERE TRIM(value) <> '')
        THROW 50003, 'Pick at least one skill.', 1;

    BEGIN TRANSACTION;

    INSERT INTO Projects (ClientID, Title, Description, BudgetMin, BudgetMax, ApplyBy, DueDate)
    VALUES (@ClientID, @Title, @Description, @BudgetMin, @BudgetMax, @ApplyBy, @DueDate);

    DECLARE @ProjectID INT = SCOPE_IDENTITY();

    INSERT INTO ProjectRequirements (ProjectID, RequirementText)
    SELECT @ProjectID, TRIM(REPLACE(value, CHAR(13), ''))
    FROM STRING_SPLIT(@Requirements, CHAR(10))
    WHERE TRIM(REPLACE(value, CHAR(13), '')) <> '';

    INSERT INTO ProjectSkills (ProjectID, SkillID)
    SELECT DISTINCT @ProjectID, s.SkillID
    FROM STRING_SPLIT(@SkillIDs, ',') x
    JOIN Skills s ON s.SkillID = TRY_CAST(x.value AS INT) AND s.IsActive = 1;

    COMMIT;

    SELECT @ProjectID AS ProjectID;
END
GO

CREATE OR ALTER PROCEDURE sp_SubmitProposal
    @UserID       INT,
    @ProjectID    INT,
    @Price        DECIMAL(10,2),
    @DeliveryDays INT,
    @CoverLetter  NVARCHAR(2000)
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @FreelancerID INT = (
        SELECT f.FreelancerID
        FROM FreelancerProfiles f
        JOIN Users u ON u.UserID = f.UserID
        WHERE f.UserID = @UserID AND u.AccountStatus = 'Active'
    );

    IF @FreelancerID IS NULL
        THROW 50011, 'You need an active freelancer profile to send a proposal.', 1;

    DECLARE @Status NVARCHAR(20), @ApplyBy DATE, @OwnerUserID INT;

    SELECT @Status = p.Status, @ApplyBy = p.ApplyBy, @OwnerUserID = c.UserID
    FROM Projects p
    JOIN ClientProfiles c ON c.ClientID = p.ClientID
    WHERE p.ProjectID = @ProjectID;

    IF @Status IS NULL
        THROW 50012, 'That project does not exist.', 1;
    IF @OwnerUserID = @UserID
        THROW 50013, 'You cannot send a proposal to your own project.', 1;
    IF @Status <> 'Open'
        THROW 50014, 'This project is no longer taking proposals.', 1;
    IF @ApplyBy < CAST(GETDATE() AS DATE)
        THROW 50015, 'The deadline for proposals has passed.', 1;
    IF EXISTS (SELECT 1 FROM Proposals
               WHERE ProjectID = @ProjectID AND FreelancerID = @FreelancerID AND Status = 'Submitted')
        THROW 50016, 'You already have a proposal on this project.', 1;

    INSERT INTO Proposals (ProjectID, FreelancerID, Price, DeliveryDays, CoverLetter)
    VALUES (@ProjectID, @FreelancerID, @Price, @DeliveryDays, @CoverLetter);

    SELECT CAST(SCOPE_IDENTITY() AS INT) AS ProposalID;
END
GO

CREATE OR ALTER PROCEDURE sp_AssignFreelancer
    @UserID     INT,
    @ProposalID INT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    BEGIN TRANSACTION;

    DECLARE @ProjectID INT, @ProposalStatus NVARCHAR(20), @Price DECIMAL(10,2), @FreelancerStatus NVARCHAR(20);

    SELECT @ProjectID = pr.ProjectID, @ProposalStatus = pr.Status, @Price = pr.Price, @FreelancerStatus = u.AccountStatus
    FROM Proposals pr
    JOIN FreelancerProfiles f ON f.FreelancerID = pr.FreelancerID
    JOIN Users u ON u.UserID = f.UserID
    WHERE pr.ProposalID = @ProposalID;

    DECLARE @ProjectStatus NVARCHAR(20), @OwnerUserID INT;

    -- Lock the project row so two simultaneous hire clicks cannot both assign a freelancer
    SELECT @ProjectStatus = p.Status, @OwnerUserID = c.UserID
    FROM Projects p WITH (UPDLOCK, ROWLOCK)
    JOIN ClientProfiles c ON c.ClientID = p.ClientID
    WHERE p.ProjectID = @ProjectID;

    IF @ProjectID IS NULL
        THROW 50021, 'That proposal does not exist.', 1;
    IF @OwnerUserID <> @UserID
        THROW 50022, 'Only the project owner can choose a freelancer.', 1;
    IF @ProjectStatus <> 'Open' OR EXISTS (SELECT 1 FROM Assignments WHERE ProjectID = @ProjectID)
        THROW 50023, 'A freelancer has already been chosen for this project.', 1;
    IF @ProposalStatus <> 'Submitted'
        THROW 50024, 'That proposal can no longer be accepted.', 1;
    IF @FreelancerStatus <> 'Active'
        THROW 50025, 'That freelancer''s account is suspended.', 1;

    INSERT INTO Assignments (ProjectID, ProposalID, AgreedPrice)
    VALUES (@ProjectID, @ProposalID, @Price);

    COMMIT;

    SELECT CAST(SCOPE_IDENTITY() AS INT) AS AssignmentID;
END
GO

-- Ranks active freelancers by how many required project skills they share, then rating
CREATE OR ALTER PROCEDURE sp_MatchFreelancers
    @ProjectID INT
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @Required INT = (SELECT COUNT(*) FROM ProjectSkills WHERE ProjectID = @ProjectID);
    DECLARE @OwnerUserID INT = (
        SELECT c.UserID FROM Projects p JOIN ClientProfiles c ON c.ClientID = p.ClientID
        WHERE p.ProjectID = @ProjectID
    );

    SELECT TOP 5
        f.FreelancerID,
        u.FullName,
        f.Headline,
        COUNT(*) AS MatchingSkills,
        @Required AS RequiredSkills,
        dbo.fn_FreelancerRating(f.FreelancerID) AS Rating
    FROM ProjectSkills ps
    JOIN FreelancerSkills fs ON fs.SkillID = ps.SkillID
    JOIN FreelancerProfiles f ON f.FreelancerID = fs.FreelancerID
    JOIN Users u ON u.UserID = f.UserID
    WHERE ps.ProjectID = @ProjectID
      AND u.AccountStatus = 'Active'
      AND f.UserID <> @OwnerUserID
    GROUP BY f.FreelancerID, u.FullName, f.Headline
    ORDER BY MatchingSkills DESC, Rating DESC;
END
GO

CREATE OR ALTER PROCEDURE sp_RevenueReport
    @From DATE,
    @To   DATE
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        DATEFROMPARTS(YEAR(PaidAt), MONTH(PaidAt), 1) AS MonthStart,
        SUM(CASE WHEN AssignmentID IS NOT NULL THEN Amount ELSE 0 END) AS ProjectTotal,
        SUM(CASE WHEN OrderID IS NOT NULL THEN Amount ELSE 0 END) AS ServiceTotal,
        SUM(Amount) AS Total,
        COUNT(*) AS PaymentCount
    FROM Payments
    WHERE Status = 'Paid'
      AND PaidAt >= @From
      AND PaidAt < DATEADD(DAY, 1, @To)
    GROUP BY DATEFROMPARTS(YEAR(PaidAt), MONTH(PaidAt), 1)
    ORDER BY MonthStart;
END
GO
