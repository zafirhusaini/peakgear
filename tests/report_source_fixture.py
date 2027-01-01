import re,sqlite3,time
from pathlib import Path
s=Path('app/Libraries/ReportEnquiry.php').read_text()
db=sqlite3.connect(':memory:')
db.create_function('CURDATE',0,lambda:'2027-01-02')
db.create_function('IF',3,lambda c,a,b:a if c else b)
db.create_function('GREATEST',-1,max)
db.create_function('DATE_FORMAT',2,lambda d,f:d[:7] if d else None)
db.executescript("""
CREATE TABLE users(id INTEGER PRIMARY KEY,name,email,phone,created_at,role);
CREATE TABLE rentals(id INTEGER PRIMARY KEY,rental_code,user_id,pickup_date,return_due_date,rental_days,total_amount,status,actual_pickup_date,actual_return_date,cancelled_at,collected_by,returned_by,payment_due_at,created_at,remarks);
CREATE TABLE rental_items(id INTEGER PRIMARY KEY,rental_id,equipment_id,quantity,daily_rate,subtotal,returned_qty,damaged_qty,inspection_notes,created_at);
CREATE TABLE equipment_items(id INTEGER PRIMARY KEY,item_code,name,category,daily_rate,total_stock,company_hold_stock,damaged_stock,is_active);
CREATE TABLE payments(id INTEGER PRIMARY KEY,rental_id,transaction_reference,amount,payment_method,status,paid_at,created_at,environment,provider);
CREATE TABLE payment_refunds(id INTEGER PRIMARY KEY,payment_id,reference,status,created_at,updated_at,administrator_id);
INSERT INTO users VALUES (1,'A','a@x','1','2026-01-01','hiker'),(2,'B','b@x','2','2026-01-01','hiker'),(3,'Admin','z@x','3','2026-01-01','admin');
INSERT INTO equipment_items VALUES (1,'E1','Tent','Camping Tents',10,10,2,1,1),(2,'E2','Tent2','Camping Tents',20,10,0,0,1),(3,'E3','Unused','Other',10,7,0,0,1);
INSERT INTO rentals VALUES (1,'R1',1,'2027-01-01','2027-01-03',2,130,'returned',NULL,NULL,NULL,3,3,NULL,'2027-01-01',NULL),(2,'R2',1,'2027-01-02','2027-01-06',4,200,'confirmed',NULL,NULL,NULL,NULL,NULL,NULL,'2027-01-02',NULL);
INSERT INTO rental_items VALUES (1,1,1,2,10,40,2,1,NULL,'2027-01-01'),(2,1,2,1,20,40,1,0,NULL,'2027-01-01'),(3,2,1,3,10,120,0,0,NULL,'2027-01-02');
INSERT INTO payments VALUES (1,1,'P1',130,'card','failed',NULL,'2027-01-01','test','simulated'),(2,1,'P2',130,'card','paid','2027-01-01','2027-01-01','test','simulated');
""")
for key in ['rentals','inventory','payments','items','customers','refunds']:
    q=s.split(chr(39)+key+chr(39)+'=>'+(' ' if key=='inventory' else '')+chr(34),1)[1].split(chr(34),1)[0].replace("$mode","environment='test' AND provider='simulated'").replace("$paymentMode","p.environment='test' AND p.provider='simulated'")
    q=q.replace(' AS SIGNED',' AS INTEGER')
    globals()[key]=q
    db.execute(q).fetchall()
assert db.execute(f'SELECT COUNT(*),SUM(total_amount),SUM(net_revenue) FROM ({rentals})').fetchone()==(2,330,130)
assert db.execute(f"SELECT rental_code FROM ({rentals}) WHERE status='returned' AND total_amount>100").fetchall()==[('R1',)]
assert db.execute(f"SELECT available_stock FROM ({inventory}) WHERE id=1").fetchone()==(4,)
assert db.execute(f"SELECT item_code FROM ({inventory}) WHERE booking_count=0").fetchall()==[('E3',)]
assert db.execute(f"SELECT customer_name FROM ({customers}) WHERE booking_count=0").fetchall()==[('B',)]
assert db.execute(f"SELECT AVG(rental_days) FROM (SELECT DISTINCT rental_id,category,rental_days FROM ({items})) WHERE category='Camping Tents'").fetchone()==(3.0,)
assert db.execute(f"SELECT paid_month,SUM(net_revenue) FROM ({payments}) WHERE paid_month IS NOT NULL GROUP BY paid_month").fetchall()==[('2027-01',130)]
assert db.execute(f"SELECT equipment_id,SUM(damaged_qty) FROM ({items}) GROUP BY equipment_id ORDER BY 2 DESC LIMIT 1").fetchone()==(1,1)
# large fixture, fixed query count, no production writes
db.executemany("INSERT INTO rentals VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[(i,'R'+str(i),1,'2027-01-02','2027-01-03',1,100,'confirmed',None,None,None,None,None,None,'2027-01-02',None) for i in range(3,5001)])
start=time.perf_counter()
assert db.execute(f'SELECT COUNT(*) FROM ({rentals})').fetchone()==(5000,)
rows=db.execute(f'SELECT rental_code FROM ({rentals}) ORDER BY id DESC LIMIT 25 OFFSET 25').fetchall()
assert len(rows)==25 and rows[0]==('R4975',)
print('PASS: six SQL source projections on isolated SQLite compatibility fixture, grain, dates/availability, revenue, absence, damage and 5,000-record pagination; not MySQL integration.')
