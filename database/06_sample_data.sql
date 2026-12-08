USE FreelanceAI;
GO

SET NOCOUNT ON;

-- Demo password for all sample accounts: NSBM@2026
DECLARE @hash NVARCHAR(255) = N'$2y$12$8uJ9kiF2WHI4x5TN/mSxouPT/79FFcS4DvcP795FJNTa.SkxSEQmO';

INSERT INTO Users (Email, PasswordHash, FullName, IsAdmin, AccountStatus, CreatedAt) VALUES
('group1project@freelanceai.com',        @hash, 'Nadeesha Fernando',      1, 'Active',    '2026-06-01 09:00'),
('ruwan.jayasinghe@gmail.com',           @hash, 'Ruwan Jayasinghe',       0, 'Active',    '2026-06-03 10:15'),
('shalini.w@outlook.com',                @hash, 'Shalini Wickramasinghe', 0, 'Active',    '2026-06-05 14:20'),
('dinesh.r@gmail.com',                   @hash, 'Dinesh Rajapaksha',      0, 'Active',    '2026-06-08 08:45'),
('kavindu.perera@students.nsbm.ac.lk',   @hash, 'Kavindu Perera',         0, 'Active',    '2026-06-10 11:30'),
('tharindu.silva@gmail.com',             @hash, 'Tharindu Silva',         0, 'Active',    '2026-06-12 16:05'),
('sanduni.j@icloud.com',                 @hash, 'Sanduni Jayawardena',    0, 'Active',    '2026-06-15 09:50'),
('kasun.perera@students.nsbm.ac.lk',     @hash, 'Kasun Perera',           0, 'Active',    '2026-06-18 19:10'),
('hasini.w@outlook.com',                 @hash, 'Hasini Wijesinghe',      0, 'Active',    '2026-06-20 13:00'),
('sahan.a@gmail.com',                    @hash, 'Sahan Abeywardena',      0, 'Active',    '2026-06-22 10:40'),
('hiruni.d@icloud.com',                  @hash, 'Hiruni Dissanayake',     0, 'Active',    '2026-06-25 15:25'),
('malith.g@students.nsbm.ac.lk',         @hash, 'Malith Gunawardena',     0, 'Active',    '2026-06-27 20:00'),
('ishara.s@outlook.com',                 @hash, 'Ishara Senanayake',      0, 'Active',    '2026-06-29 07:55'),
('chamara.b@gmail.com',                  @hash, 'Chamara Bandara',        0, 'Active',    '2026-07-01 12:10'),
('dilini.k@students.nsbm.ac.lk',         @hash, 'Dilini Karunaratne',     0, 'Active',    '2026-07-02 17:35'),
('nuwan.b@icloud.com',                   @hash, 'Nuwan Bandara',          0, 'Active',    '2026-07-04 09:20'),
('dilan.e@gmail.com',                    @hash, 'Dilan Ekanayake',        0, 'Suspended', '2026-07-06 11:45');

INSERT INTO ClientProfiles (UserID, DisplayName, Bio, Website, CreatedAt) VALUES
(2,  'Serendib Telecom',      'Mobile network operator. Our analytics team is small, so we hire for focused ML work.', 'https://serendibtel.lk', '2026-06-03 10:20'),
(3,  'Hill Country Retail',   'Twelve supermarkets in the central province. We have years of customer feedback and no time to read it.', NULL, '2026-06-05 14:30'),
(4,  'Mihiri Garments',       'Garment factory in Katunayake, around 800 machines on the floor.', 'https://mihiri.lk', '2026-06-08 09:00'),
(5,  'Kelani People Ops',     'HR team for a 1,200 person BPO.', NULL, '2026-06-10 11:40'),
(6,  'Lanka Mart',            'Supermarket chain with 40 outlets and in-store pharmacies.', 'https://lankamart.lk', '2026-06-12 16:10'),
(7,  'Arunodaya Accounting',  'Accounting firm. We process a lot of paper invoices for SME clients.', NULL, '2026-06-15 10:00'),
(8,  'Kasun Perera',          'I sell property part time and want better listings.', NULL, '2026-10-18 21:00'),
(9,  'Callpoint BPO',         'Call centre with 300 agents across two sites.', 'https://callpoint.lk', '2026-06-20 13:10'),
(10, 'Saviya Microfinance',   'Microfinance lender working with rural women entrepreneurs.', 'https://saviya.lk', '2026-06-22 10:50'),
(11, 'Uva Tea Collective',    'Small tea estates selling direct to customers online.', 'https://uvatea.lk', '2026-06-25 15:30');

INSERT INTO FreelancerProfiles (UserID, Headline, Bio, PortfolioUrl, CreatedAt) VALUES
(8,  'Computer vision and OCR engineer',         'Five years building document and image pipelines with OpenCV, Tesseract and PyTorch.', 'https://github.com/kasunp-demo', '2026-06-18 19:20'),
(9,  'Data analyst who likes messy spreadsheets', 'Operations analyst by day. I build dashboards and simple risk models in Python and Power BI.', NULL, '2026-06-20 13:20'),
(10, 'ML engineer, churn and credit risk',       'Built scoring models for two banks. Mostly scikit-learn and XGBoost, explained with SHAP.', 'https://github.com/sahan-ml', '2026-06-22 11:00'),
(11, 'Generative AI and prompt workflows',       'I help small teams use LLMs and image models without breaking things.', NULL, '2026-06-25 15:40'),
(12, 'NLP for Sinhala, Tamil and English',       'MSc in computational linguistics. Text classification, topic modelling and translation.', 'https://github.com/malith-nlp', '2026-06-27 20:10'),
(13, 'Forecasting and analytics dashboards',     'Retail demand forecasting with Prophet and LightGBM, delivered as dashboards people actually open.', NULL, '2026-06-29 08:00'),
(14, 'LLM and RAG engineer',                     'Retrieval augmented chatbots over company documents. LangChain, pgvector, Azure OpenAI.', 'https://github.com/chamarab-ai', '2026-07-01 12:20'),
(15, 'Computer vision for manufacturing',        'Defect detection and quality control models. Have deployed on factory edge devices.', 'https://github.com/dilinik-cv', '2026-07-02 17:40'),
(16, 'Speech recognition and MLOps',             'Whisper fine-tuning, call analytics, and putting models behind APIs.', NULL, '2026-07-04 09:30'),
(17, 'Data labelling team lead',                 'Small team doing image and text annotation.', NULL, '2026-07-06 11:50');

INSERT INTO Skills (SkillName, IsActive) VALUES
('Machine Learning', 1),
('Deep Learning', 1),
('Natural Language Processing', 1),
('Computer Vision', 1),
('Generative AI', 1),
('Data Analytics', 1),
('Python', 1),
('PyTorch', 1),
('LLM Fine-tuning', 1),
('Prompt Engineering', 1),
('MLOps', 1),
('Time Series Forecasting', 1),
('Speech Recognition', 1),
('Data Labelling', 1),
('Chatbot Scripting', 0);

INSERT INTO FreelancerSkills (FreelancerID, SkillID) VALUES
(1, 4), (1, 7), (1, 8), (1, 2),
(2, 6), (2, 7), (2, 1),
(3, 1), (3, 7), (3, 6),
(4, 5), (4, 10), (4, 9),
(5, 3), (5, 7), (5, 1), (5, 2),
(6, 12), (6, 6), (6, 1), (6, 7),
(7, 3), (7, 5), (7, 9), (7, 7),
(8, 4), (8, 2), (8, 8), (8, 11),
(9, 13), (9, 11), (9, 2), (9, 7),
(10, 14), (10, 4);

INSERT INTO ServiceCategories (CategoryName, IsActive) VALUES
('Machine Learning Models', 1),
('NLP and Text', 1),
('Computer Vision', 1),
('Generative AI', 1),
('Data Analytics and Dashboards', 1),
('Chatbots and Assistants', 1),
('Model Deployment', 1),
('Data Labelling', 1),
('AI Consulting', 1),
('Speech and Audio', 1),
('Crypto Trading Bots', 0);

INSERT INTO Services (FreelancerID, CategoryID, Title, Description, Price, DeliveryDays, IsActive, CreatedAt) VALUES
(3,  1,  'Churn or credit risk model from your CSV',             'Send a cleaned CSV and a target column. You get a trained model, a short report on what drives the score, and the notebook.', 450, 7, 1, '2026-07-01'),
(5,  2,  'Sentiment analysis for Sinhala, Tamil and English',   'Labels up to 50,000 reviews or comments as positive, negative or neutral, with a summary of common complaints.', 300, 5, 1, '2026-07-02'),
(8,  3,  'Custom object detection model trained on your images', 'YOLO model trained on up to 2,000 of your labelled images, with accuracy numbers and an export for edge devices.', 650, 10, 1, '2026-07-05'),
(7,  6,  'RAG chatbot over your PDFs and documents',            'A chatbot that answers questions from your own documents and shows the source page for every answer.', 550, 7, 1, '2026-07-06'),
(6,  5,  'Sales dashboard with a 12 week forecast',             'Power BI or Streamlit dashboard built on your sales data, with a forecast per product group.', 380, 6, 1, '2026-07-08'),
(4,  4,  'Prompt pack and workflow for your marketing team',    'Tested prompts and a one page guide for writing ads, captions and emails with any chat assistant.', 150, 3, 1, '2026-07-10'),
(9,  10, 'Transcribe and summarise up to 20 hours of audio',    'Whisper based transcription for English and Sinhala recordings, plus a summary per file.', 220, 4, 1, '2026-07-12'),
(9,  7,  'Deploy your model as an API on Azure or AWS',         'Wraps your trained model in a small API with a health check and a usage guide.', 400, 5, 1, '2026-07-15'),
(1,  3,  'OCR pipeline for receipts and invoices',              'Extracts supplier, date, totals and line items from scanned invoices into a spreadsheet.', 350, 6, 1, '2026-07-18'),
(2,  9,  'One hour AI feasibility call with a written summary', 'We go through your idea, your data and your budget. You get a written yes, no or not yet.', 80, 2, 1, '2026-07-20'),
(10, 8,  'Label 1,000 images with bounding boxes',              'Bounding box annotation in YOLO or COCO format with a second person checking each batch.', 120, 4, 1, '2026-07-22'),
(4,  4,  'Fine-tune an image model on your product photos',     'Custom image model that generates new product shots in your style.', 500, 8, 0, '2026-07-25');

INSERT INTO Projects (ClientID, Title, Description, BudgetMin, BudgetMax, ApplyBy, DueDate, CreatedAt) VALUES
(1,  'Customer churn prediction for prepaid users',          'We want to know which prepaid customers are likely to leave next month so the retention team can call them first. We have 18 months of usage and top-up data.', 1500, 3000, '2026-08-10', '2026-09-30', '2026-07-28'),
(2,  'Sentiment classifier for product reviews in Sinhala and Tamil', 'Our reviews come in three languages and often mix them in one sentence. Need a classifier we can run every week.', 800, 1500, '2026-08-20', '2026-10-15', '2026-08-02'),
(3,  'Fabric defect detection on the production line',       'Cameras are already installed above two cutting tables. We need a model that flags holes, stains and weaving faults.', 2500, 5000, '2026-09-01', '2026-11-15', '2026-08-12'),
(4,  'HR policy chatbot for employees',                      'Staff keep emailing HR the same questions. We want a chatbot that answers from our 40 policy documents and says when it does not know.', 1200, 2500, '2026-09-10', '2026-10-31', '2026-08-25'),
(5,  'Sales forecasting dashboard for 40 outlets',           'Weekly forecast per outlet and product group so managers can plan orders. Data is in SQL Server.', 1000, 2000, '2026-09-20', '2026-11-20', '2026-09-01'),
(6,  'Extract data from scanned supplier invoices',          'About 2,000 invoices a month arrive as scans. We want supplier, date, tax and total pulled into Excel.', 900, 1800, '2026-10-15', '2026-12-20', '2026-09-28'),
(7,  'Fine-tune a small LLM to write property listings',     'I have 600 listings I wrote myself. I want a model that writes new ones in the same tone from a few bullet points.', 2000, 4000, '2026-10-20', '2026-12-31', '2026-10-05'),
(10, 'Tea leaf grading from photos',                         'Pluckers send photos of leaf batches. We want a model that estimates the grade so we can pay fairly on the spot.', 3000, 6000, '2026-11-01', '2027-01-31', '2026-10-10'),
(8,  'Speech to text for call centre recordings',            'Transcribe calls in English and Sinhala and tag the reason for calling.', 1500, 3500, '2026-11-05', '2027-01-15', '2026-10-15'),
(9,  'Repayment risk scoring for a microfinance loan book',  'Simple, explainable model that flags loans likely to fall behind. Field officers must understand why.', 2500, 4500, '2026-11-10', '2027-02-10', '2026-10-20'),
(10, 'Background removal for our online shop photos',        'Around 300 product photos need clean white backgrounds, and we want a script we can reuse.', 600, 1200, '2027-01-10', '2027-02-28', '2026-11-25'),
(2,  'Topic modelling on ten years of customer complaints',  'Find the main complaint themes and how they changed over time. Around 90,000 records.', 800, 1600, '2027-01-15', '2027-03-15', '2026-11-28'),
(5,  'Demand forecasting for our pharmacy counters',         'Forecast weekly demand for the top 300 medicines across 40 pharmacies to cut stock outs.', 1500, 3000, '2027-01-20', '2027-03-31', '2026-12-01'),
(4,  'Image generator for social media ad variations',       'Generate ten ad variations from one product photo.', 500, 1000, '2026-10-30', '2026-12-15', '2026-10-01');

INSERT INTO ProjectRequirements (ProjectID, RequirementText) VALUES
(1, 'Use the last 18 months of usage and top-up data'),
(1, 'Explain the top reasons behind each prediction'),
(1, 'Deliver a scoring script we can run monthly'),
(2, 'Handle mixed language sentences'),
(2, 'At least 85% accuracy on our labelled test set'),
(3, 'Detect holes, stains and weaving faults'),
(3, 'Run on the existing camera feed in under one second per frame'),
(3, 'Hand over training code and model weights'),
(4, 'Answer only from our policy documents'),
(4, 'Show the policy name for each answer'),
(5, 'Read directly from our SQL Server database'),
(5, 'Forecast per outlet and product group'),
(6, 'Output an Excel file per batch'),
(6, 'Flag invoices it could not read'),
(7, 'Keep the tone of my existing listings'),
(7, 'Run on a single GPU or a cheap API'),
(8, 'Work from phone photos taken in daylight'),
(8, 'Give a grade and a confidence score'),
(9, 'Support English and Sinhala'),
(9, 'Tag each call with a reason code'),
(10, 'Model must be explainable to field officers'),
(10, 'Use only data we already collect'),
(11, 'White background, product centred'),
(11, 'Reusable Python script'),
(12, 'Show how topics change by year'),
(12, 'Plain English summary of each topic'),
(13, 'Forecast for the top 300 medicines'),
(13, 'Weekly granularity'),
(14, 'Ten variations per product photo');

INSERT INTO ProjectSkills (ProjectID, SkillID) VALUES
(1, 1), (1, 7), (1, 6),
(2, 3), (2, 7),
(3, 4), (3, 2), (3, 8),
(4, 3), (4, 5), (4, 9),
(5, 12), (5, 6),
(6, 4), (6, 7),
(7, 9), (7, 5),
(8, 4), (8, 2),
(9, 13), (9, 3),
(10, 1), (10, 6),
(11, 4), (11, 7),
(12, 3), (12, 6),
(13, 12), (13, 6), (13, 1),
(14, 5);

INSERT INTO Proposals (ProjectID, FreelancerID, Price, DeliveryDays, CoverLetter, SubmittedAt) VALUES
(1,  3,  2400, 30, 'I built churn models for two banks. I would start with a gradient boosted model and SHAP explanations.', '2026-07-30'),
(1,  6,  2100, 35, 'I can do this with LightGBM and a monthly retraining script.', '2026-08-01'),
(2,  5,  1200, 40, 'Code-mixed Sinhala and English is exactly what my MSc was on.', '2026-08-05'),
(2,  7,  1450, 30, 'I would fine-tune a multilingual transformer on your labels.', '2026-08-06'),
(3,  8,  4200, 50, 'I have deployed defect detection in two textile plants. Happy to visit the floor.', '2026-08-15'),
(3,  1,  3900, 60, 'OpenCV preprocessing plus a YOLO model, tested on your camera feed.', '2026-08-18'),
(4,  7,  2000, 30, 'This is my main kind of work. I will show the source for every answer.', '2026-08-27'),
(4,  5,  1800, 35, 'I can build this with an open source model if data cannot leave your network.', '2026-08-29'),
(5,  6,  1600, 45, 'Retail forecasting is what I do most. I can read straight from SQL Server.', '2026-09-03'),
(5,  2,  1500, 50, 'Power BI dashboard with Prophet forecasts per outlet.', '2026-09-05'),
(6,  1,  1400, 40, 'I already have an invoice OCR pipeline I can adapt to your suppliers.', '2026-10-01'),
(7,  4,  3200, 45, 'I would use LoRA on a small open model so you can run it cheaply.', '2026-10-08'),
(7,  7,  3500, 40, 'Fine-tuning plus a simple web form for your bullet points.', '2026-10-09'),
(8,  8,  5200, 60, 'Leaf grading is similar to fabric inspection. I would collect 2,000 photos first.', '2026-10-14'),
(9,  9,  2800, 50, 'Whisper fine-tuned on your calls, then a classifier for reason codes.', '2026-10-18'),
(10, 2,  3800, 60, 'Logistic regression with clear reasons per loan. Field officers will get a one page guide.', '2026-10-24'),
(10, 6,  4100, 55, 'Gradient boosting with SHAP explanations.', '2026-10-25'),
(11, 8,  950,  14, 'Segmentation model plus a batch script.', '2026-11-28'),
(11, 1,  800,  20, 'I can use rembg and tune it for your tea packaging.', '2026-11-30'),
(11, 10, 600,  10, 'My team can clean these by hand and with a script.', '2026-12-01'),
(12, 5,  1300, 30, 'BERTopic over the full history, with a yearly trend chart.', '2026-11-30'),
(12, 7,  1500, 25, 'LLM assisted topic labelling so the summaries read well.', '2026-12-02'),
(12, 2,  1100, 35, 'Topic modelling with a Power BI report.', '2026-12-03'),
(13, 6,  2400, 40, 'Same approach as the outlet forecasting I did for Lanka Mart, extended to medicines.', '2026-12-03'),
(13, 3,  2700, 30, 'Hierarchical forecasting per pharmacy and medicine group.', '2026-12-04'),
(14, 4,  700,  10, 'Quick job, I can do this in a week.', '2026-10-03');

UPDATE Proposals SET Status = 'Withdrawn' WHERE ProposalID = 23;

INSERT INTO Assignments (ProjectID, ProposalID, AgreedPrice, StartedAt, DeliveredAt, CompletedAt) VALUES
(1,  1,  2400, '2026-08-12', '2026-09-25', '2026-09-28'),
(2,  3,  1200, '2026-08-22', '2026-10-05', '2026-10-08'),
(3,  5,  4200, '2026-09-03', '2026-11-10', '2026-11-12'),
(4,  7,  2000, '2026-09-12', '2026-10-25', '2026-10-27'),
(5,  9,  1600, '2026-09-22', '2026-11-15', '2026-11-18'),
(6,  11, 1400, '2026-10-17', '2026-12-02', NULL),
(7,  12, 3200, '2026-10-22', '2026-12-04', NULL),
(8,  14, 5200, '2026-11-03', NULL, NULL),
(9,  15, 2800, '2026-11-07', NULL, NULL),
(10, 16, 3800, '2026-11-12', NULL, NULL);

UPDATE Projects SET Status = 'Completed' WHERE ProjectID IN (1, 2, 3, 4, 5);
UPDATE Projects SET Status = 'Delivered' WHERE ProjectID IN (6, 7);
UPDATE Projects SET Status = 'Cancelled' WHERE ProjectID = 14;
UPDATE Proposals SET Status = 'Rejected' WHERE ProjectID = 14;

INSERT INTO ServiceOrders (ServiceID, ClientID, TitleAtOrder, PriceAtOrder, DeliveryDaysAtOrder, Notes, Status, OrderedAt, StartedAt, DeliveredAt, CompletedAt) VALUES
(1,  1,  'Churn or credit risk model from your CSV',             450, 7,  'Postpaid customers only this time.',       'Completed',   '2026-07-05', '2026-07-06', '2026-07-12', '2026-07-13'),
(2,  2,  'Sentiment analysis for Sinhala, Tamil and English',   250, 5,  'About 20,000 reviews from our app.',       'Completed',   '2026-07-08', '2026-07-08', '2026-07-12', '2026-07-14'),
(4,  4,  'RAG chatbot over your PDFs and documents',            550, 7,  'Pilot with 10 documents before the big project.', 'Completed', '2026-08-02', '2026-08-03', '2026-08-09', '2026-08-10'),
(5,  5,  'Sales dashboard with a 12 week forecast',             380, 6,  NULL,                                        'Completed',   '2026-08-10', '2026-08-11', '2026-08-16', '2026-08-18'),
(10, 6,  'One hour AI feasibility call with a written summary', 80,  2,  'Is invoice OCR worth it for us?',          'Completed',   '2026-09-02', '2026-09-03', '2026-09-04', '2026-09-04'),
(7,  8,  'Transcribe and summarise up to 20 hours of audio',    220, 4,  'Sample of 50 calls before the full project.', 'Completed', '2026-09-15', '2026-09-15', '2026-09-18', '2026-09-19'),
(3,  10, 'Custom object detection model trained on your images', 650, 10, 'Detect tea leaf vs stalk in photos.',     'Completed',   '2026-10-01', '2026-10-02', '2026-10-11', '2026-10-12'),
(6,  7,  'Prompt pack and workflow for your marketing team',    150, 3,  'Property listings and Facebook posts.',    'Delivered',   '2026-11-20', '2026-11-20', '2026-11-22', NULL),
(8,  9,  'Deploy your model as an API on Azure or AWS',         400, 5,  'Our credit model, Azure please.',          'In Progress', '2026-11-28', '2026-11-29', NULL, NULL),
(9,  6,  'OCR pipeline for receipts and invoices',              350, 6,  'Receipts this time, not invoices.',        'In Progress', '2026-12-02', '2026-12-03', NULL, NULL),
(4,  3,  'RAG chatbot over your PDFs and documents',            550, 7,  'Safety manuals for the factory floor.',    'Pending',     '2026-12-05', NULL, NULL, NULL),
(11, 5,  'Label 1,000 images with bounding boxes',              120, 4,  'Shelf photos.',                            'Cancelled',   '2026-11-10', NULL, NULL, NULL);

INSERT INTO Payments (AssignmentID, OrderID, Amount, Status, CreatedAt, PaidAt) VALUES
(1,    NULL, 2400, 'Paid',    '2026-09-28', '2026-09-29'),
(2,    NULL, 1200, 'Paid',    '2026-10-08', '2026-10-09'),
(3,    NULL, 4200, 'Paid',    '2026-11-12', '2026-11-13'),
(4,    NULL, 2000, 'Paid',    '2026-10-27', '2026-10-28'),
(5,    NULL, 1600, 'Pending', '2026-11-18', NULL),
(NULL, 1,    450,  'Paid',    '2026-07-05', '2026-07-05'),
(NULL, 2,    250,  'Paid',    '2026-07-08', '2026-07-08'),
(NULL, 3,    550,  'Paid',    '2026-08-02', '2026-08-02'),
(NULL, 4,    380,  'Paid',    '2026-08-10', '2026-08-10'),
(NULL, 5,    80,   'Paid',    '2026-09-02', '2026-09-02'),
(NULL, 6,    220,  'Paid',    '2026-09-15', '2026-09-15'),
(NULL, 7,    650,  'Paid',    '2026-10-01', '2026-10-01'),
(NULL, 8,    150,  'Paid',    '2026-11-20', '2026-11-20'),
(NULL, 9,    400,  'Paid',    '2026-11-28', '2026-11-28'),
(NULL, 10,   350,  'Paid',    '2026-12-02', '2026-12-02'),
(NULL, 11,   550,  'Pending', '2026-12-05', NULL),
(NULL, 12,   120,  'Failed',  '2026-11-10', NULL);

INSERT INTO Reviews (AssignmentID, OrderID, ReviewerID, RevieweeID, Rating, Comment, CreatedAt) VALUES
(1,    NULL, 2,  10, 5, 'Clear explanations, the retention team uses the scores every month.', '2026-09-30'),
(1,    NULL, 10, 2,  5, 'Good data and quick answers to questions.', '2026-09-30'),
(2,    NULL, 3,  12, 4, 'Accurate on Sinhala, a bit weaker on Tamil slang.', '2026-10-10'),
(2,    NULL, 12, 3,  5, 'Well labelled test set made this easy.', '2026-10-10'),
(3,    NULL, 4,  15, 5, 'Came to the factory twice. Model catches faults our QC missed.', '2026-11-14'),
(4,    NULL, 5,  14, 4, 'Works well, needed one extra round to handle old policy versions.', '2026-10-29'),
(4,    NULL, 14, 5,  4, 'Some documents were scanned images, which slowed things down.', '2026-10-29'),
(5,    NULL, 6,  13, 3, 'Forecasts are useful but two outlets were missing at first.', '2026-11-19'),
(NULL, 1,    2,  10, 5, 'Fast and exactly what was described.', '2026-07-14'),
(NULL, 2,    3,  12, 5, 'Great value.', '2026-07-15'),
(NULL, 2,    12, 3,  4, 'Clear brief.', '2026-07-15'),
(NULL, 3,    5,  14, 5, 'Pilot went well, so we hired him for the full project.', '2026-08-11'),
(NULL, 4,    6,  13, 4, 'Nice dashboard.', '2026-08-19'),
(NULL, 5,    7,  9,  5, 'Honest advice. Told us what would not work.', '2026-09-05'),
(NULL, 6,    9,  16, 4, 'Good transcripts, summaries were a bit short.', '2026-09-20'),
(NULL, 6,    16, 9,  5, 'Audio files were well organised.', '2026-09-20'),
(NULL, 7,    11, 15, 2, 'Model works on clean photos only, struggled with real field photos.', '2026-10-13');

INSERT INTO Complaints (RaisedBy, AssignmentID, OrderID, Subject, Details, Status, AdminNote, CreatedAt, ResolvedAt) VALUES
(6,  5,    NULL, 'Two outlets missing from the dashboard', 'The Galle and Matara outlets are not in the forecast.', 'Resolved', 'Freelancer added both outlets. Client confirmed.', '2026-11-16', '2026-11-18'),
(13, 5,    NULL, 'Payment not made after completion', 'Project was marked complete on 18 Nov but the payment is still pending.', 'Open', NULL, '2026-12-01', NULL),
(4,  3,    NULL, 'Delivery two days later than proposed', 'Not a big problem but we want it on record.', 'Resolved', 'Freelancer explained camera access was delayed by the client side. No action.', '2026-11-11', '2026-11-12'),
(11, NULL, 7,    'Model does not work on field photos', 'Accuracy drops a lot on photos from the estate.', 'Resolved', 'Freelancer agreed to retrain on 200 field photos at no cost.', '2026-10-13', '2026-10-16'),
(6,  NULL, 12,   'Order cancelled but payment shows Failed', 'We cancelled before work started. Want to make sure we were not charged.', 'Resolved', 'Payment was never taken. Failed status is correct.', '2026-11-11', '2026-11-11'),
(8,  NULL, 8,    'Prompt pack delivered without the Facebook part', 'Only property listing prompts were included.', 'Open', NULL, '2026-11-23', NULL),
(14, 4,    NULL, 'Client sent scanned documents only', 'Brief said text PDFs. Extra OCR work was needed.', 'Resolved', 'Both parties agreed the extra round was fair. Closed.', '2026-10-20', '2026-10-22'),
(10, 1,    NULL, 'Client asked for extra segments after delivery', 'Requested a new customer segment after the scope was agreed.', 'Resolved', 'Client agreed to post a separate project for it.', '2026-09-26', '2026-09-27'),
(9,  NULL, 6,    'Summaries shorter than expected', 'Some summaries were one line.', 'Resolved', 'Freelancer re-ran with a longer template.', '2026-09-19', '2026-09-20'),
(3,  2,    NULL, 'Tamil slang accuracy', 'Accuracy on Tamil slang is lower than on Sinhala.', 'Open', NULL, '2026-10-12', NULL);
GO
