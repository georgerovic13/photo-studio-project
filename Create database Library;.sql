Create database Library;
Use Library;

Create Table Categories(
CategoryID INT IDENTITY(1,1) PRIMARY KEY NOT NULL,
CategoryName Varchar(50) not null unique
);

Create table Books(
BookID int identity(1,1) primary key not null,
BookCode Varchar(20)  NOT NULL UNIQUE,
Title Varchar(100) NOT NULL,
Price Decimal(10,2) not null,
CopiesAvailable int not null,
CategoryID int,
Constraint CK_Books_Price
Check (Price > 0),
Constraint CK_Books_CopiesAvailable
Check (CopiesAvailable >= 0),
constraint FK_Books_CategoryID
Foreign key (CategoryID)
references Categories(CategoryID)
)


Create table Members(
MemberID int identity(1,1) primary key not null,
MemberNo Varchar(20) UNIQUE NOT NULL,
FirstName Varchar(50) not null,
LastName Varchar(50) not null,
Email Varchar(100) UNIQUE null,
MemberType Varchar(20) not null,
Constraint CK_Members_MemberType
Check (MemberType In ('Student','Faculty','Guest'))
)


Create table Borrowings (
BorrowID int identity(1,1) primary key not null,
MemberID int not null,
BookID int not null,
Quantity int not null,
RentalFee decimal (10,2) not null,
BorrowDate DATE,
Status varchar(20) not null default('Borrowed'),
Constraint CK_Borrowings_Quantity
Check (Quantity > 0),
Constraint CK_Borrowings_Status
Check (Status In ('Borrowed','Returned','Overdue')),
constraint FK_Borrowings_MemberID
Foreign key (MemberID)
references Members(MemberID),
constraint FK_Borrowings_BookID
Foreign key (BookID)
references Books(BookID)
)



insert into Categories (CategoryName) Values 
('Fiction'),
('Science'),
('Technology'),
('History');

Insert into Books (BookCode,Title,Price,CopiesAvailable,CategoryID) Values
('FIC001' , 'The Silent River', 350.0, 12,1),
('FIC002' , 'Island Of Echoes', 420.0, 8,1),
('SCI001' , 'Basic Physics', 550.0, 15,2),
('SCI002' , 'Human Biology', 600.0, 5,2),
('TEC001' , 'Learning SQL Server', 750.0, 20,3),
('TEC002' , 'Web Design Basics', 480.0, 18,3),
('HIS001' , 'Philippine History', 520.0, 10,4),
('HIS002' , 'Ancient Civilization', 390.0, 3,4);

insert into Members(MemberNo,FirstName,LastName,Email,MemberType)Values 
('MEM001', 'Rico', 'Dela Cruz', 'rico@gmail.com', 'Student'),
('MEM002', 'Sofia', 'Ramos', 'sofia@gmail.com', 'Student'),
('MEM003', 'Miguel', 'Torres', 'miguel@gmail.com', 'Faculty'),
('MEM004', 'Angela', 'Bautista', Null, 'Guest'),
('MEM005', 'Paolo', 'Navarro', 'paolo@gmail.com', 'Student');

Insert into Borrowings(MemberID,BookID,Quantity,RentalFee,BorrowDate, Status) VALUES
(1, 1 ,1 ,30.00, '2026-10-01', 'Returned'),
(1, 5 ,2 ,50.00, '2026-10-01', 'Returned'),
(2, 3 ,1 ,40.00, '2026-10-02', 'Returned'),
(2, 5 ,1 ,50.00, '2026-10-03', 'Overdue'),
(3, 7 ,1 ,35.00, '2026-10-03', 'Returned'),
(3, 6 ,3 ,45.00, '2026-10-04',  DEFAULT),
(4, 1 ,2 ,30.00, '2026-10-04',  DEFAULT),
(1, 3 ,1 ,40.00, '2026-10-05', 'Overdue'),
(2, 4 ,1 ,45.00, '2026-10-05', DEFAULT ),
(4, 5 ,1 ,50.00, '2026-10-06', 'Returned');


select
BookCode,
Title,
Price
from Books;



select
BookCode,
Title,
Price
from Books
where Price > 500;


select
BookCode,
Title,
Price
from Books
where CategoryID in (1 , 3);


select
BookCode,
Title,
Price
from Books
where Title Like'%Basic%';


select
COUNT(*) as TotalBookCount,
MAX(Price) AS HighestPrice,
Min(Price) as LowestPrice,
AVG(Price) AS AveragePrice
from Books


select
Sum(Quantity * RentalFee) as TotalBorrowingFee
from Borrowings;

select*from Categories
order by CategoryID asc;

select
CategoryID,
sum(CopiesAvailable) as TotalAvailableQuantity
from Books
group by CategoryID;

select
BookID,
Sum(Quantity) as TotalBorrowedBooks
from Borrowings
group by BookID 
Having sum(Quantity) >=2;


select 
b.BookCode,
b.Title,
c.CategoryName,
b.Price,
b.CopiesAvailable
from Books b
join Categories c on b.CategoryID = c.CategoryID


select 
m.MemberNo,
m.FirstName + ' ' + m.LastName as FullName,
b.Title,
br.Quantity,
br.BorrowDate
from Borrowings br
join Members m on br.MemberID = m.MemberID
join Books b on br.BookID = b.BookID;


select
    b.BookID,
    b.BookCode,
    b.Title
from Books b
left join Borrowings br
    ON b.BookID = br.BookID
WHERE br.BookID IS NULL;

select
BookID,
Title,
Price
from Books
where Price > (
select AVG(Price) 
FROM Books);

SELECT 
m.MemberNo,
FirstName + ' ' + LastName as FullName
FROM Members m
where (
select 
count(*)
from Borrowings b 
where B.MemberID= M.MemberID
) >= 2;

SELECT
    M.MemberNo,
    CONCAT(M.FirstName, ' ', M.LastName) AS MemberName
FROM Members M
WHERE EXISTS (
    SELECT 1
    FROM Borrowings B
    WHERE B.MemberID = M.MemberID
      AND B.Status = 'Overdue'
);

SELECT 
b.Title,
sum(br.Quantity) as TotalBorrowedQuantity,
sum(br.Quantity * br.RentalFee) as TotalFee
FROM Borrowings br 
join Books b on br.BookID = b.BookID
group by b.BookID, b.Title
order by TotalFee desc;

Update Members
set Email = 'ricodelacruz@mail.com'
where MemberID = 1;

select *from Books

update Books
set Price=350 + (350*0.10)
where BookID = 1 ;

delete from books 
where BookID = 1;