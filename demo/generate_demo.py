import json,random,datetime
random.seed(7)
T=datetime.date(2026,12,17)
d=lambda k:(T-datetime.timedelta(days=k)).isoformat()
B={"config":{"name":"AquaPure Demo Beverages","address":"MIDC Area, Demo City, Maharashtra","gstin":"27ABCDE1234F1Z5","state":"Maharashtra","phone":"+91 90000 00000","fssai":"11500000000000","prefix":"AP-","warnDays":7,"dueDays":15,"salaryDay":7,"minBoxes":20,"bank":"Demo Bank · A/c 0000000000 · IFSC DEMO0000001"}}
M=[("pf1000","Preform 1 litre","pcs",30000,8000,2.6),("pf500","Preform 500 ml","pcs",25000,6000,1.7),("pf200","Preform 200 ml","pcs",11000,3000,1.1),("cap","Caps 28 mm","pcs",60000,15000,0.35),("lb1000","Label 1 litre","pcs",34000,5000,0.32),("lb500","Label 500 ml","pcs",24000,5000,0.25),("lb200","Label 200 ml","pcs",12000,4000,0.2),("shrink","Shrink film (LDPE)","kg",250,60,145),("ink","Coder ink & make-up","litre",6,2,2400),("antiscalant","Antiscalant chemical","kg",25,5,310)]
B["materials"]=[dict(id=i,name=n,unit=u,opening=o,min=m,cost=c) for i,n,u,o,m,c in M]
B["products"]=[dict(id="p1000",name="1 litre bottle",litres=1,bottlesPerBox=12,rate=132,gst=5,hsn="22011010",bom={"pf1000":1,"cap":1,"lb1000":1,"shrink":0.0035,"ink":0.000002}),
 dict(id="p500",name="500 ml bottle",litres=0.5,bottlesPerBox=24,rate=168,gst=5,hsn="22011010",bom={"pf500":1,"cap":1,"lb500":1,"shrink":0.0022,"ink":0.000002}),
 dict(id="p200",name="200 ml bottle",litres=0.2,bottlesPerBox=48,rate=240,gst=5,hsn="22011010",bom={"pf200":1,"cap":1,"lb200":1,"shrink":0.0012,"ink":0.000002})]
pr=[];n=0
for k in range(30,-1,-1):
  if (T-datetime.timedelta(days=k)).weekday()==6: continue
  for p,base in [("p1000",1500),("p500",1100),("p200",500)]:
    if p=="p200" and k%2: continue
    g=int(base*random.uniform(.8,1.15));n+=1;pr.append(dict(id=f"pr{n}",date=d(k),productId=p,bottles=g,damaged=int(g*random.uniform(.008,.025)),shift="Day"))
B["production"]=pr
B["purchases"]=[dict(id="pu1",date=d(20),materialId="pf1000",qty=20000,amount=52000,supplier="Demo Preforms Co.",bill="DP-118"),dict(id="pu2",date=d(12),materialId="cap",qty=40000,amount=14000,supplier="Demo Closures",bill="DC-77"),dict(id="pu3",date=d(9),materialId="shrink",qty=100,amount=14500,supplier="Demo Films",bill="DF-31"),dict(id="pu4",date=d(4),materialId="pf500",qty=15000,amount=25500,supplier="Demo Preforms Co.",bill="DP-131")]
cust=[("c1","Shree Ganesh Traders","27AAAAA1111A1Z1"),("c2","Om Sai Distributors","27BBBBB2222B1Z2"),("c3","Hotel Sunrise",""),("c4","City Kirana Stores","")]
B["customers"]=[dict(id=i,name=nm,gstin=g,phone="+91 9xxxx xxxxx",state="Maharashtra",address="Demo City") for i,nm,g in cust]

B["staff"]=[dict(id="s1",name="Ramesh Patil",role="Plant operator",salary=16000,active="Yes"),dict(id="s2",name="Sunita Jadhav",role="Lab chemist",salary=18000,active="Yes"),dict(id="s3",name="Vikas More",role="Helper",salary=10000,active="Yes"),dict(id="s4",name="Anil Shinde",role="Driver",salary=13000,active="Yes")]
B["salary"]=[dict(id="sa1",date=d(12),staffId="s1",month="2026-11",type="Salary",amount=16000,mode="UPI"),dict(id="sa2",date=d(12),staffId="s2",month="2026-11",type="Salary",amount=18000,mode="Bank transfer"),dict(id="sa3",date=d(11),staffId="s3",month="2026-11",type="Salary",amount=10000,mode="Cash"),dict(id="sa4",date=d(6),staffId="s4",month="2026-12",type="Advance",amount=3000,mode="Cash")]
B["expenses"]=[dict(id="e1",date=d(14),category="Electricity",amount=38500,paidTo="MSEDCL"),dict(id="e2",date=d(10),category="Diesel / generator",amount=6200),dict(id="e3",date=d(8),category="Transport & fuel",amount=9400),dict(id="e4",date=d(5),category="Lab & testing",amount=4500),dict(id="e5",date=d(2),category="Loading / labour",amount=5200),dict(id="e6",date=d(16),category="Rent",amount=15000)]
B["damages"]=[dict(id="d1",date=d(9),type="Machine part",machine="Blow moulding machine",item="Heater 2 kW",qty=1,cost=2800),dict(id="d2",date=d(5),type="Machine part",machine="Filling & capping machine",item="Capping head chuck",qty=1,cost=1900),dict(id="d3",date=d(3),type="Material",materialId="lb1000",item="Labels torn",qty=300,cost=96),dict(id="d4",date=d(1),type="Finished bottles",productId="p1000",item="Dropped while loading",qty=24,cost=0)]

# --- make the demo consistent: openings cover usage, invoices sell ~92% of what was made ---
import math
made={p["id"]:0 for p in B["products"]}
for x in pr: made[x["productId"]]+=x["bottles"]
use={m["id"]:0 for m in B["materials"]}
for x in pr:
  bom=[p for p in B["products"] if p["id"]==x["productId"]][0]["bom"]
  for mid,q in bom.items(): use[mid]+=q*(x["bottles"]+x["damaged"])
left={"pf1000":1.35,"pf500":1.5,"pf200":1.25,"cap":1.4,"lb1000":1.12,"lb500":1.6,"lb200":1.5,"shrink":1.3,"ink":2,"antiscalant":1}
for m in B["materials"]:
  pur=sum(p["qty"] for p in B["purchases"] if p["materialId"]==m["id"])
  m["opening"]=max(0,math.ceil(use[m["id"]]*left[m["id"]]-pur)) if m["id"]!="antiscalant" else 25
bpb={"p1000":12,"p500":24,"p200":48};rate={"p1000":132,"p500":168,"p200":240};names={"p1000":"1 litre bottle","p500":"500 ml bottle","p200":"200 ml bottle"}
target={p:int(made[p]/bpb[p]*0.92) for p in made}
days=[k for k in range(30,-1,-1) if (T-datetime.timedelta(days=k)).weekday()!=6]
inv=[];num=0;remaining=dict(target)
for idx,k in enumerate(days):
  for _ in range(2):
    c=random.choice(cust);items=[]
    for p in ["p1000","p500","p200"]:
      share=remaining[p]//max(1,(len(days)-idx)*2)
      q=max(0,min(remaining[p],int(share*random.uniform(.7,1.3))))
      if q>0: items.append(dict(productId=p,name=names[p],hsn="22011010",bpb=bpb[p],qty=q,rate=rate[p],gst=5));remaining[p]-=q
    if not items: continue
    tx=sum(i["qty"]*i["rate"] for i in items);tax=tx*.05;tot=round(tx+tax);num+=1
    paid=tot if k>12 or random.random()<.6 else random.choice([0,round(tot/2)])
    inv.append(dict(id=f"i{num}",no=f"AP-{num:04d}",date=d(k),customerId=c[0],customer=dict(name=c[1],gstin=c[2],address="Demo City"),interstate=False,items=items,taxable=tx,tax=tax,total=tot,paid=paid))
B["invoices"]=inv
json.dump(B,open('demo-data.json','w'))
print(len(pr),'production',len(inv),'invoices',{p:(made[p]//bpb[p],target[p]) for p in made})

