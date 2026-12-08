USE FreelanceAI;
GO

CREATE OR ALTER VIEW vw_FreelancerSummary
AS
SELECT
    f.FreelancerID,
    f.UserID,
    u.FullName,
    f.Headline,
    u.AccountStatus,
    (SELECT COUNT(*) FROM FreelancerSkills fs WHERE fs.FreelancerID = f.FreelancerID) AS SkillCount,
    dbo.fn_FreelancerRating(f.FreelancerID) AS Rating,
    (SELECT COUNT(*)
       FROM Reviews r
       LEFT JOIN Assignments a ON a.AssignmentID = r.AssignmentID
       LEFT JOIN Proposals pr ON pr.ProposalID = a.ProposalID
       LEFT JOIN ServiceOrders o ON o.OrderID = r.OrderID
       LEFT JOIN Services s ON s.ServiceID = o.ServiceID
      WHERE r.RevieweeID = f.UserID
        AND COALESCE(pr.FreelancerID, s.FreelancerID) = f.FreelancerID) AS ReviewCount,
    (SELECT COUNT(*)
       FROM Assignments a
       JOIN Proposals pr ON pr.ProposalID = a.ProposalID
      WHERE pr.FreelancerID = f.FreelancerID AND a.CompletedAt IS NOT NULL)
    +
    (SELECT COUNT(*)
       FROM ServiceOrders o
       JOIN Services s ON s.ServiceID = o.ServiceID
      WHERE s.FreelancerID = f.FreelancerID AND o.Status = 'Completed') AS CompletedJobs,
    (SELECT ISNULL(SUM(pay.Amount), 0)
       FROM Payments pay
       LEFT JOIN Assignments a ON a.AssignmentID = pay.AssignmentID
       LEFT JOIN Proposals pr ON pr.ProposalID = a.ProposalID
       LEFT JOIN ServiceOrders o ON o.OrderID = pay.OrderID
       LEFT JOIN Services s ON s.ServiceID = o.ServiceID
      WHERE pay.Status = 'Paid'
        AND COALESCE(pr.FreelancerID, s.FreelancerID) = f.FreelancerID) AS TotalEarned
FROM FreelancerProfiles f
JOIN Users u ON u.UserID = f.UserID;
GO

CREATE OR ALTER VIEW vw_ClientProjectSummary
AS
SELECT
    p.ProjectID,
    p.ClientID,
    c.UserID AS ClientUserID,
    c.DisplayName AS ClientName,
    p.Title,
    p.Status,
    p.BudgetMin,
    p.BudgetMax,
    p.ApplyBy,
    p.DueDate,
    p.CreatedAt,
    (SELECT COUNT(*) FROM Proposals pr WHERE pr.ProjectID = p.ProjectID AND pr.Status <> 'Withdrawn') AS ProposalCount,
    a.AssignmentID,
    acc.FreelancerID,
    fu.FullName AS FreelancerName,
    a.AgreedPrice,
    CAST(CASE WHEN p.Status = 'In Progress' AND p.DueDate < CAST(GETDATE() AS DATE) THEN 1 ELSE 0 END AS BIT) AS IsOverdue
FROM Projects p
JOIN ClientProfiles c ON c.ClientID = p.ClientID
LEFT JOIN Assignments a ON a.ProjectID = p.ProjectID
LEFT JOIN Proposals acc ON acc.ProposalID = a.ProposalID
LEFT JOIN FreelancerProfiles f ON f.FreelancerID = acc.FreelancerID
LEFT JOIN Users fu ON fu.UserID = f.UserID;
GO

-- Flattens both project and service payments into one view for dashboards and admin screens
CREATE OR ALTER VIEW vw_PaymentSummary
AS
SELECT
    pay.PaymentID,
    CASE WHEN pay.AssignmentID IS NOT NULL THEN 'Project' ELSE 'Service' END AS PaidFor,
    pay.AssignmentID,
    pay.OrderID,
    COALESCE(p.Title, o.TitleAtOrder) AS Title,
    c.ClientID,
    c.UserID AS ClientUserID,
    c.DisplayName AS ClientName,
    f.FreelancerID,
    f.UserID AS FreelancerUserID,
    fu.FullName AS FreelancerName,
    pay.Amount,
    pay.Status,
    pay.CreatedAt,
    pay.PaidAt
FROM Payments pay
LEFT JOIN Assignments a ON a.AssignmentID = pay.AssignmentID
LEFT JOIN Projects p ON p.ProjectID = a.ProjectID
LEFT JOIN Proposals pr ON pr.ProposalID = a.ProposalID
LEFT JOIN ServiceOrders o ON o.OrderID = pay.OrderID
LEFT JOIN Services s ON s.ServiceID = o.ServiceID
JOIN ClientProfiles c ON c.ClientID = COALESCE(p.ClientID, o.ClientID)
JOIN FreelancerProfiles f ON f.FreelancerID = COALESCE(pr.FreelancerID, s.FreelancerID)
JOIN Users fu ON fu.UserID = f.UserID;
GO
