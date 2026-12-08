USE FreelanceAI;
GO

-- 1. Open projects still accepting proposals
SELECT p.ProjectID, p.Title, c.DisplayName AS Client, p.BudgetMin, p.BudgetMax, p.ApplyBy,
       STRING_AGG(s.SkillName, ', ') AS Skills
FROM Projects p
JOIN ClientProfiles c ON c.ClientID = p.ClientID
JOIN ProjectSkills ps ON ps.ProjectID = p.ProjectID
JOIN Skills s ON s.SkillID = ps.SkillID
WHERE p.Status = 'Open' AND p.ApplyBy >= CAST(GETDATE() AS DATE)
GROUP BY p.ProjectID, p.Title, c.DisplayName, p.BudgetMin, p.BudgetMax, p.ApplyBy, p.CreatedAt
ORDER BY p.CreatedAt DESC;

-- 2. Active freelancers who have Computer Vision
SELECT v.FullName, v.Headline, v.Rating, v.ReviewCount, v.CompletedJobs
FROM vw_FreelancerSummary v
JOIN FreelancerSkills fs ON fs.FreelancerID = v.FreelancerID
JOIN Skills s ON s.SkillID = fs.SkillID
WHERE s.SkillName = 'Computer Vision' AND v.AccountStatus = 'Active'
ORDER BY v.Rating DESC;

-- 3. Top rated freelancers (with at least two reviews)
SELECT TOP 5 FullName, Rating, ReviewCount, CompletedJobs, TotalEarned
FROM vw_FreelancerSummary
WHERE ReviewCount >= 2
ORDER BY Rating DESC, ReviewCount DESC;

-- 4. Active services and price ranges by category
SELECT sc.CategoryName, COUNT(sv.ServiceID) AS Services, MIN(sv.Price) AS Cheapest, MAX(sv.Price) AS Dearest
FROM ServiceCategories sc
LEFT JOIN Services sv ON sv.CategoryID = sc.CategoryID AND sv.IsActive = 1
WHERE sc.IsActive = 1
GROUP BY sc.CategoryName
ORDER BY Services DESC;

-- 5. Project counts by status
SELECT Status, COUNT(*) AS Projects FROM Projects GROUP BY Status;

-- 6. Proposal counts by status
SELECT Status, COUNT(*) AS Proposals FROM Proposals GROUP BY Status;

-- 7. Service order counts by status
SELECT Status, COUNT(*) AS Orders FROM ServiceOrders GROUP BY Status;

-- 8. Payment totals by status
SELECT Status, COUNT(*) AS Payments, SUM(Amount) AS Total FROM Payments GROUP BY Status;

-- 9. Most requested skills across projects
SELECT TOP 5 s.SkillName, COUNT(*) AS Projects
FROM ProjectSkills ps JOIN Skills s ON s.SkillID = ps.SkillID
GROUP BY s.SkillName
ORDER BY Projects DESC;

-- 10. Total paid spend per client
SELECT ClientName, COUNT(*) AS Payments, SUM(Amount) AS TotalPaid
FROM vw_PaymentSummary
WHERE Status = 'Paid'
GROUP BY ClientName
ORDER BY TotalPaid DESC;

-- 11. Overdue in-progress projects
SELECT ProjectID, Title, ClientName, FreelancerName, DueDate
FROM vw_ClientProjectSummary
WHERE IsOverdue = 1;

-- 12. Service orders whose snapshot price differs from today's listing price
SELECT o.OrderID, o.TitleAtOrder, o.PriceAtOrder, s.Price AS PriceNow
FROM ServiceOrders o JOIN Services s ON s.ServiceID = o.ServiceID
WHERE o.PriceAtOrder <> s.Price;

-- 13. Accounts acting as both client and freelancer
SELECT u.FullName, c.DisplayName AS AsClient, f.Headline AS AsFreelancer
FROM Users u
JOIN ClientProfiles c ON c.UserID = u.UserID
JOIN FreelancerProfiles f ON f.UserID = u.UserID;

-- 14. Stored functions and procedures check
SELECT dbo.fn_FreelancerRating(8) AS DiliniRating;
SELECT dbo.fn_AmountOutstanding(5, NULL) AS StillOwedOnAssignment5;
EXEC sp_MatchFreelancers @ProjectID = 13;
EXEC sp_RevenueReport @From = '2026-07-01', @To = '2026-12-31';
GO
