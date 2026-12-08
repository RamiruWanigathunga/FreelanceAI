USE FreelanceAI;
SET NOCOUNT ON;
GO

CREATE OR ALTER PROCEDURE #expect_error @name NVARCHAR(200), @sql NVARCHAR(MAX)
AS
BEGIN
    BEGIN TRY
        BEGIN TRANSACTION;
        EXEC sp_executesql @sql;
        IF @@TRANCOUNT > 0 ROLLBACK;
        PRINT 'FAIL  ' + @name + '  (no error was raised)';
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK;
        PRINT 'PASS  ' + @name + '  ->  ' + ERROR_MESSAGE();
    END CATCH
END
GO

EXEC #expect_error 'Proposal on own project',
    N'EXEC sp_SubmitProposal @UserID = 11, @ProjectID = 11, @Price = 500, @DeliveryDays = 5, @CoverLetter = ''me''';

EXEC #expect_error 'Second live proposal on the same project',
    N'EXEC sp_SubmitProposal @UserID = 13, @ProjectID = 13, @Price = 2000, @DeliveryDays = 30, @CoverLetter = ''again''';

EXEC #expect_error 'Proposal after the deadline',
    N'INSERT INTO Projects (ClientID, Title, Description, BudgetMin, BudgetMax, ApplyBy, DueDate)
      VALUES (1, ''Late test'', ''x'', 100, 200, DATEADD(DAY, -1, GETDATE()), DATEADD(DAY, 30, GETDATE()));
      DECLARE @id INT = SCOPE_IDENTITY();
      EXEC sp_SubmitProposal @UserID = 12, @ProjectID = @id, @Price = 150, @DeliveryDays = 5, @CoverLetter = ''late''';

EXEC #expect_error 'Proposal on a cancelled project',
    N'EXEC sp_SubmitProposal @UserID = 12, @ProjectID = 14, @Price = 600, @DeliveryDays = 5, @CoverLetter = ''x''';

EXEC #expect_error 'Suspended user sends a proposal',
    N'EXEC sp_SubmitProposal @UserID = 17, @ProjectID = 12, @Price = 900, @DeliveryDays = 10, @CoverLetter = ''x''';

EXEC #expect_error 'Second freelancer assigned to the same project',
    N'EXEC sp_AssignFreelancer @UserID = 2, @ProposalID = 2';

EXEC #expect_error 'Someone other than the owner picks a proposal',
    N'EXEC sp_AssignFreelancer @UserID = 3, @ProposalID = 24';

EXEC #expect_error 'Assignment using a proposal from another project',
    N'INSERT INTO Assignments (ProjectID, ProposalID, AgreedPrice) VALUES (11, 24, 100)';

EXEC #expect_error 'Project with minimum budget above maximum',
    N'INSERT INTO Projects (ClientID, Title, Description, BudgetMin, BudgetMax, ApplyBy, DueDate)
      VALUES (1, ''x'', ''x'', 500, 100, ''2027-01-01'', ''2027-02-01'')';

EXEC #expect_error 'Project with proposal deadline after due date',
    N'INSERT INTO Projects (ClientID, Title, Description, BudgetMin, BudgetMax, ApplyBy, DueDate)
      VALUES (1, ''x'', ''x'', 100, 500, ''2027-03-01'', ''2027-02-01'')';

EXEC #expect_error 'User reviews themselves',
    N'INSERT INTO Reviews (AssignmentID, ReviewerID, RevieweeID, Rating) VALUES (3, 15, 15, 5)';

EXEC #expect_error 'Rating of 6',
    N'INSERT INTO Reviews (AssignmentID, ReviewerID, RevieweeID, Rating) VALUES (3, 15, 4, 6)';

EXEC #expect_error 'Second review by the same person on the same job',
    N'INSERT INTO Reviews (AssignmentID, ReviewerID, RevieweeID, Rating) VALUES (1, 2, 10, 4)';

EXEC #expect_error 'Negative payment',
    N'INSERT INTO Payments (AssignmentID, Amount) VALUES (6, -50)';

EXEC #expect_error 'Payment linked to both a project and an order',
    N'INSERT INTO ServiceOrders (ServiceID, ClientID, TitleAtOrder, PriceAtOrder, DeliveryDaysAtOrder) VALUES (2, 1, ''x'', 300, 5);
      INSERT INTO Payments (AssignmentID, OrderID, Amount) VALUES (6, SCOPE_IDENTITY(), 100)';

EXEC #expect_error 'Second payment for the same assignment',
    N'INSERT INTO Payments (AssignmentID, Amount) VALUES (1, 2400)';

EXEC #expect_error 'Paid payment moved back to Pending',
    N'UPDATE Payments SET Status = ''Pending'' WHERE PaymentID = 1';

EXEC #expect_error 'Two accounts with the same email',
    N'INSERT INTO Users (Email, PasswordHash, FullName) VALUES (''ruwan.jayasinghe@gmail.com'', ''x'', ''Copy'')';

EXEC #expect_error 'Deleting a client who has projects',
    N'DELETE FROM ClientProfiles WHERE ClientID = 1';
GO

PRINT '';
PRINT '--- Happy path (rolled back) ---';
BEGIN TRANSACTION;

DECLARE @p TABLE (ProjectID INT);
INSERT INTO @p EXEC sp_CreateProject
    @UserID = 3, @Title = N'Chatbot for store opening hours', @Description = N'Simple FAQ bot.',
    @BudgetMin = 200, @BudgetMax = 400, @ApplyBy = '2027-02-01', @DueDate = '2027-03-01',
    @Requirements = N'Answer in Sinhala and English
Pull hours from our spreadsheet', @SkillIDs = N'3,5';
DECLARE @ProjectID INT = (SELECT ProjectID FROM @p);

EXEC sp_SubmitProposal @UserID = 14, @ProjectID = @ProjectID, @Price = 350, @DeliveryDays = 7, @CoverLetter = N'Easy one.';
EXEC sp_SubmitProposal @UserID = 12, @ProjectID = @ProjectID, @Price = 300, @DeliveryDays = 10, @CoverLetter = N'Bilingual is my thing.';

PRINT 'Before assignment:';
SELECT ProposalID, FreelancerID, Status FROM Proposals WHERE ProjectID = @ProjectID;

DECLARE @Chosen INT = (SELECT ProposalID FROM Proposals WHERE ProjectID = @ProjectID AND FreelancerID = 5);
EXEC sp_AssignFreelancer @UserID = 3, @ProposalID = @Chosen;

PRINT 'After assignment (trigger has run):';
SELECT p.Status AS ProjectStatus, pr.ProposalID, pr.Status AS ProposalStatus
FROM Projects p JOIN Proposals pr ON pr.ProjectID = p.ProjectID
WHERE p.ProjectID = @ProjectID;

DECLARE @AssignmentID INT = (SELECT AssignmentID FROM Assignments WHERE ProjectID = @ProjectID);
INSERT INTO Payments (AssignmentID, Amount) VALUES (@AssignmentID, 300);
SELECT dbo.fn_AmountOutstanding(@AssignmentID, NULL) AS OutstandingBeforePaying;
UPDATE Payments SET Status = 'Paid' WHERE AssignmentID = @AssignmentID;
SELECT dbo.fn_AmountOutstanding(@AssignmentID, NULL) AS OutstandingAfterPaying, PaidAt
FROM Payments WHERE AssignmentID = @AssignmentID;

ROLLBACK;
GO
