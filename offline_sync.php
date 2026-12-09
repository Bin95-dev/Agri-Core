<?php
session_start();
include __DIR__.'/includes/header.php';
?>

<div class="container py-4">
    <h3>Offline Distributions</h3>
    <p>Click "Sync All" to send offline distributions to the server.</p>
    <button id="syncAllBtn" class="btn btn-success mb-3">Sync All Offline Data</button>
    <ul id="offlineList" class="list-group"></ul>
</div>

<script>
let db;
const request = indexedDB.open("OfflineDistributionDB",1);

request.onupgradeneeded = function(e){
    db = e.target.result;
    if(!db.objectStoreNames.contains("distributions")){
        db.createObjectStore("distributions",{keyPath:"id", autoIncrement:true});
    }
};

request.onsuccess = function(e){
    db = e.target.result;
    loadOfflineData();
};

function loadOfflineData(){
    const tx=db.transaction('distributions','readonly');
    const store=tx.objectStore('distributions');
    const getAll=store.getAll();
    getAll.onsuccess=function(){
        const list=document.getElementById('offlineList');
        list.innerHTML='';
        if(getAll.result.length===0){
            list.innerHTML='<li class="list-group-item">No offline data</li>';
        } else {
            getAll.result.forEach(d=>{
                const li=document.createElement('li');
                li.className='list-group-item';
                li.textContent=`Farmer: ${d.rsbsa_no}, Seed: ${d.seed_type}, Qty: ${d.quantity}, Date: ${d.distribution_date}`;
                list.appendChild(li);
            });
        }
    }
}

// Sync all offline data
document.getElementById('syncAllBtn').addEventListener('click', ()=>{
    if(!navigator.onLine){ alert('You are offline. Cannot sync.'); return; }
    const tx=db.transaction('distributions','readonly');
    const store=tx.objectStore('distributions');
    const getAll=store.getAll();
    getAll.onsuccess=function(){
        const data = getAll.result;
        if(data.length===0){ alert('No offline data to sync.'); return; }

        data.forEach(d=>{
            const formData = new FormData();
            for(const k in d) formData.append(k,d[k]);
            formData.append('offline_sync',1);

            fetch('process_distribution.php',{method:'POST',body:formData})
            .then(r=>r.json())
            .then(res=>{
                if(res.success){
                    const txDel=db.transaction('distributions','readwrite');
                    txDel.objectStore('distributions').delete(d.id);
                    loadOfflineData(); // Refresh list
                } else {
                    console.error(res.error);
                }
            }).catch(err=>console.error(err));
        });

        alert('Offline data synced.');
    }
});
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
