// ===== IndexedDB Setup =====
let db;
const request = indexedDB.open("OfflineDistributionDB", 1);
request.onupgradeneeded = e => {
  db = e.target.result;
  if (!db.objectStoreNames.contains("distributions")) {
    db.createObjectStore("distributions", { keyPath: "id", autoIncrement: true });
  }
  if (!db.objectStoreNames.contains("farmers")) {
    db.createObjectStore("farmers", { keyPath: "id" });
  }
  if (!db.objectStoreNames.contains("stock")) {
    db.createObjectStore("stock", { keyPath: "seed_type" });
  }
};
request.onsuccess = e => {
  db = e.target.result;
  loadOfflineData();
  syncOfflineData();
};

// ===== Sample Data for Offline =====
const sampleFarmers = [
  {id:1, first_name:'Juan', middle_name:'D', last_name:'Santos', rsbsa_no:'RSB001'},
  {id:2, first_name:'Maria', middle_name:'A', last_name:'Cruz', rsbsa_no:'RSB002'},
];
const sampleStock = [
  {seed_type:'High Yield', stock_quantity:50},
  {seed_type:'Organic', stock_quantity:30},
];

// Load initial data into IndexedDB if empty
function loadOfflineData() {
  const txF = db.transaction("farmers","readwrite");
  const storeF = txF.objectStore("farmers");
  sampleFarmers.forEach(f=>storeF.put(f));

  const txS = db.transaction("stock","readwrite");
  const storeS = txS.objectStore("stock");
  sampleStock.forEach(s=>storeS.put(s));
}

// ===== Search =====
const searchInput = document.getElementById('searchInput');
const autocompleteList = document.getElementById('autocompleteList');
searchInput.addEventListener('input', function(){
  const val = this.value.toLowerCase();
  autocompleteList.innerHTML='';
  if(!val) return;

  const tx = db.transaction("farmers","readonly");
  const store = tx.objectStore("farmers");
  const getAll = store.getAll();
  getAll.onsuccess = () => {
    getAll.result.filter(f=>
      f.first_name.toLowerCase().includes(val) ||
      f.last_name.toLowerCase().includes(val) ||
      f.rsbsa_no.includes(val)
    ).slice(0,5).forEach(f=>{
      const item = document.createElement('a');
      item.className='list-group-item list-group-item-action';
      item.href='#';
      item.textContent = f.first_name+' '+f.middle_name+' '+f.last_name+' ('+f.rsbsa_no+')';
      item.addEventListener('click', ()=>selectFarmer(f));
      autocompleteList.appendChild(item);
    });
  };
});

// ===== Select Farmer =====
const distributionCard = document.getElementById('distributionCard');
const farmerName = document.getElementById('farmerName');
const farmerRSBSA = document.getElementById('farmerRSBSA');
const seedSelect = document.getElementById('seed_type');
let selectedFarmer = null;

function selectFarmer(farmer){
  selectedFarmer = farmer;
  farmerName.textContent = farmer.first_name+' '+farmer.middle_name+' '+farmer.last_name;
  farmerRSBSA.textContent = farmer.rsbsa_no;
  distributionCard.classList.remove('d-none');
  autocompleteList.innerHTML='';

  // Populate stock
  seedSelect.innerHTML='<option value="">-- Select --</option>';
  const tx = db.transaction("stock","readonly");
  const store = tx.objectStore("stock");
  const getAll = store.getAll();
  getAll.onsuccess = () => {
    getAll.result.forEach(s=>{
      seedSelect.innerHTML += `<option value="${s.seed_type}">${s.seed_type} (${s.stock_quantity} bags)</option>`;
    });
  };
}

// ===== Form Submit =====
const form = document.getElementById('distributionForm');
form.addEventListener('submit', function(e){
  e.preventDefault();
  if(!selectedFarmer) return;

  const data = {
    farmer_id: selectedFarmer.id,
    rsbsa_no: selectedFarmer.rsbsa_no,
    seed_type: seedSelect.value,
    quantity: parseInt(document.getElementById('quantity').value),
    distribution_date: document.getElementById('distribution_date').value,
    commodity: 'Rice',
    remarks: document.getElementById('remarks').value
  };

  if(!data.seed_type || !data.quantity || !data.distribution_date){
    alert('Please fill all required fields.');
    return;
  }

  if(navigator.onLine){
    // Online: send to server
    const formData = new FormData();
    Object.keys(data).forEach(k=>formData.append(k, data[k]));
    fetch('process_distribution.php',{method:'POST', body:formData})
      .then(r=>r.json())
      .then(res=>{
        if(res.success){ alert(res.message); form.reset(); }
        else alert(res.error||'Error occurred');
      }).catch(err=>alert('Error: '+err));
  } else {
    // Offline: save to IndexedDB
    const tx = db.transaction("distributions","readwrite");
    tx.objectStore("distributions").add(data);
    alert('Offline: Distribution saved locally and will sync when online.');
    form.reset();
  }
});

// ===== Sync Offline Data =====
function syncOfflineData(){
  if(!navigator.onLine) return;
  const tx = db.transaction("distributions","readonly");
  const store = tx.objectStore("distributions");
  const getAll = store.getAll();
  getAll.onsuccess = () => {
    getAll.result.forEach(d=>{
      const formData = new FormData();
      Object.keys(d).forEach(k=>formData.append(k,d[k]));
      fetch('process_distribution.php',{method:'POST', body:formData})
        .then(r=>r.json())
        .then(res=>{
          if(res.success){
            const txDel = db.transaction("distributions","readwrite");
            txDel.objectStore("distributions").delete(d.id);
          }
        });
    });
  };
}
window.addEventListener('online', ()=>{ console.log('Back online, syncing...'); syncOfflineData(); });
