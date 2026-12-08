USE FreelanceAI;
GO

-- Moves the project to In Progress, accepts the chosen proposal, and rejects the other open ones
-- Joins on inserted so bulk inserts in sample data still trigger properly
CREATE OR ALTER TRIGGER trg_Assignments_AfterInsert
ON Assignments
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (
        SELECT 1
        FROM inserted i
        JOIN Proposals pr ON pr.ProposalID = i.ProposalID
        WHERE pr.ProjectID <> i.ProjectID
    )
        THROW 50031, 'The proposal does not belong to that project.', 1;

    UPDATE p
    SET Status = 'In Progress'
    FROM Projects p
    JOIN inserted i ON i.ProjectID = p.ProjectID;

    UPDATE pr
    SET Status = 'Accepted'
    FROM Proposals pr
    JOIN inserted i ON i.ProposalID = pr.ProposalID;

    UPDATE pr
    SET Status = 'Rejected'
    FROM Proposals pr
    JOIN inserted i ON i.ProjectID = pr.ProjectID
    WHERE pr.Status = 'Submitted';
END
GO

-- Locks Paid payments from being altered and stamps PaidAt when a payment clears
CREATE OR ALTER TRIGGER trg_Payments_StatusGuard
ON Payments
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (
        SELECT 1
        FROM inserted i
        JOIN deleted d ON d.PaymentID = i.PaymentID
        WHERE d.Status = 'Paid' AND (i.Status <> 'Paid' OR i.Amount <> d.Amount)
    )
        THROW 50041, 'A paid payment cannot be changed.', 1;

    UPDATE pay
    SET PaidAt = SYSDATETIME()
    FROM Payments pay
    JOIN inserted i ON i.PaymentID = pay.PaymentID
    JOIN deleted d ON d.PaymentID = i.PaymentID
    WHERE i.Status = 'Paid' AND d.Status <> 'Paid';
END
GO
