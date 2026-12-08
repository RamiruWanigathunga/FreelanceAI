USE FreelanceAI;
GO

-- Average rating a freelancer got for their own freelance work (ignoring client-side reviews)
CREATE OR ALTER FUNCTION dbo.fn_FreelancerRating (@FreelancerID INT)
RETURNS DECIMAL(3,2)
AS
BEGIN
    DECLARE @rating DECIMAL(3,2);

    SELECT @rating = AVG(CAST(r.Rating AS DECIMAL(3,2)))
    FROM Reviews r
    JOIN FreelancerProfiles f ON f.FreelancerID = @FreelancerID AND r.RevieweeID = f.UserID
    LEFT JOIN Assignments a ON a.AssignmentID = r.AssignmentID
    LEFT JOIN Proposals pr ON pr.ProposalID = a.ProposalID
    LEFT JOIN ServiceOrders o ON o.OrderID = r.OrderID
    LEFT JOIN Services s ON s.ServiceID = o.ServiceID
    WHERE COALESCE(pr.FreelancerID, s.FreelancerID) = @FreelancerID;

    RETURN @rating;
END
GO

CREATE OR ALTER FUNCTION dbo.fn_AmountOutstanding (@AssignmentID INT, @OrderID INT)
RETURNS DECIMAL(10,2)
AS
BEGIN
    DECLARE @price DECIMAL(10,2), @paid DECIMAL(10,2);

    IF @AssignmentID IS NOT NULL
    BEGIN
        SELECT @price = AgreedPrice FROM Assignments WHERE AssignmentID = @AssignmentID;
        SELECT @paid = SUM(Amount) FROM Payments WHERE AssignmentID = @AssignmentID AND Status = 'Paid';
    END
    ELSE
    BEGIN
        SELECT @price = PriceAtOrder FROM ServiceOrders WHERE OrderID = @OrderID;
        SELECT @paid = SUM(Amount) FROM Payments WHERE OrderID = @OrderID AND Status = 'Paid';
    END

    RETURN ISNULL(@price, 0) - ISNULL(@paid, 0);
END
GO
