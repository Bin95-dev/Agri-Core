<?php
session_start();
require __DIR__ . '/config/database.php';

// CSRF token
if(empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$showSuccessModal = false;
if(isset($_SESSION['distribution_success'])){
    $showSuccessModal = true;
    $successMessage = $_SESSION['distribution_success'];
    unset($_SESSION['distribution_success']);
}

// Inputs
$q = htmlspecialchars(trim($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8');
$page = filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT) ?: 1;
$farmer_id = filter_input(INPUT_GET,'farmer_id',FILTER_VALIDATE_INT) ?: 0;
$limit = 10;
$offset = ($page-1)*$limit;

$results = []; $farmer = null; $stockData = [];

try {
    // Farmer search
    $params=[];
    $sql="SELECT id, rsbsa_no, first_name, middle_name, last_name, farmer_address_prv, farmer_address_mun 
          FROM rsbsa_list WHERE agency='MAFAR'";
    if($q){ $sql.=" AND (rsbsa_no LIKE :q OR first_name LIKE :q OR last_name LIKE :q)"; $params[':q']="%$q%"; }
    $sql.=" ORDER BY last_name, first_name LIMIT :offset, :limit";
    $stmt=$pdo->prepare($sql);
    if($q) $stmt->bindValue(':q',$params[':q'],PDO::PARAM_STR);
    $stmt->bindValue(':offset',$offset,PDO::PARAM_INT);
    $stmt->bindValue(':limit',$limit,PDO::PARAM_INT);
    $stmt->execute();
    $results=$stmt->fetchAll(PDO::FETCH_ASSOC);

    // Total count
    $countSql="SELECT COUNT(*) FROM rsbsa_list WHERE agency='MAFAR'";
    if($q) $countSql.=" AND (rsbsa_no LIKE :q OR first_name LIKE :q OR last_name LIKE :q)";
    $countStmt=$pdo->prepare($countSql);
    if($q) $countStmt->bindValue(':q',$params[':q'],PDO::PARAM_STR);
    $countStmt->execute();
    $total=$countStmt->fetchColumn();
    $totalPages = ceil($total/$limit);

    // Selected farmer
    if($farmer_id){
        $stmt=$pdo->prepare("SELECT * FROM rsbsa_list WHERE id=?");
        $stmt->execute([$farmer_id]);
        $farmer=$stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Stock
    $stmt=$pdo->query("SELECT seed_type, stock_quantity FROM seed_stocks");
    while($row=$stmt->fetch(PDO::FETCH_ASSOC)){
        $stockData[$row['seed_type']]=$row['stock_quantity'];
    }

}catch(Exception $e){
    $_SESSION['error']="Database error: ".$e->getMessage();
}

include __DIR__.'/includes/header.php';
?>

<div class="container py-4">
<?php if(isset($_SESSION['error'])): ?>
<div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
<?php unset($_SESSION['error']); endif; ?>

<!-- Success Modal -->
<div id="successModal" class="modal <?= $showSuccessModal?'show':'' ?>">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white"><h5>Success!</h5></div>
            <div class="modal-body text-center">
                <p><?= $successMessage ?? '' ?></p>
                <button onclick="document.getElementById('successModal').classList.remove('show')" class="btn btn-success mt-2">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Search Form -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-success text-white"><h4>Search Rice Farmers</h4></div>
    <div class="card-body">
        <input type="text" id="searchInput" class="form-control" placeholder="Type name or RSBSA No" value="<?= $q ?>">
        <div id="autocompleteList" class="list-group mt-1"></div>
    </div>
</div>

<!-- Results -->
<?php if(!$farmer && $results): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-secondary text-white"><h5>Results</h5></div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-success">
                <tr>
                    <th>RSBSA No</th><th>Name</th><th>Province</th><th>Municipality</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($results as $f): ?>
                <tr>
                    <td><?= htmlspecialchars($f['rsbsa_no']) ?></td>
                    <td><?= htmlspecialchars("{$f['first_name']} {$f['middle_name']} {$f['last_name']}") ?></td>
                    <td><?= htmlspecialchars($f['farmer_address_prv']) ?></td>
                    <td><?= htmlspecialchars($f['farmer_address_mun']) ?></td>
                    <td><a href="?farmer_id=<?= $f['id'] ?>&q=<?= urlencode($q) ?>" class="btn btn-sm btn-primary">Select</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif(!$results && $q): ?>
<div class="alert alert-warning">No farmers found.</div>
<?php endif; ?>

<!-- Distribution Form -->
<?php if($farmer): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-success text-white d-flex justify-content-between">
        <h4>Seed Distribution</h4>
        <a href="distribution.php?q=<?= urlencode($q) ?>" class="btn btn-light btn-sm">&larr; Back</a>
    </div>
    <div class="card-body">
        <h5><?= htmlspecialchars("{$farmer['first_name']} {$farmer['middle_name']} {$farmer['last_name']}") ?></h5>
        <p>RSBSA No: <?= htmlspecialchars($farmer['rsbsa_no']) ?></p>

        <!-- Sync Button -->
        <div class="mb-3 text-end">
            <button id="syncBtn" class="btn btn-info">Sync Offline Distributions</button>
        </div>

        <form id="distributionForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="farmer_id" value="<?= $farmer['id'] ?>">
            <input type="hidden" name="rsbsa_no" value="<?= htmlspecialchars($farmer['rsbsa_no']) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label>Seed Type</label>
                    <select name="seed_type" class="form-select" required>
                        <option value="">-- Select --</option>
                        <?php foreach($stockData as $type=>$qty): ?>
                        <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type) ?> (<?= (int)$qty ?> bags)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label>Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="1" required>
                </div>
                <div class="col-md-6">
                    <label>Date</label>
                    <input type="date" name="distribution_date" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label>Commodity</label>
                    <input type="text" name="commodity" class="form-control" value="Rice" readonly>
                </div>
                <div class="col-12">
                    <label>Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-success w-100"><span class="spinner" style="display:none"></span> Save Distribution</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

</div>

<script src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
// ===== IndexedDB Setup =====
let db;
const request = indexedDB.open("OfflineDistributionDB",1);

request.onupgradeneeded = function(e){
    db = e.target.result;
    if(!db.objectStoreNames.contains("distributions")){
        db.createObjectStore("distributions",{keyPath:"id", autoIncrement:true});
    }
    if(!db.objectStoreNames.contains("farmers")){
        db.createObjectStore("farmers",{keyPath:"id"});
    }
};

request.onsuccess = function(e){
    db = e.target.result;
    loadFarmersOffline();
};

// Load farmers into IndexedDB for offline search
function loadFarmersOffline(){
    if(!db) return;
    fetch('get_farmers.php')
    .then(r=>r.json())
    .then(res=>{
        if(res.success){
            const tx=db.transaction('farmers','readwrite');
            const store=tx.objectStore('farmers');
            store.clear();
            res.farmers.forEach(f=>store.put(f));
        }
    }).catch(err=>console.error('Could not fetch farmers:',err));
}

// Save distribution offline
function saveOfflineDistribution(data){
    const tx=db.transaction("distributions","readwrite");
    tx.objectStore("distributions").add(data);
    alert("Distribution saved offline. You can sync later when online.");
}

// Sync offline distributions manually
function syncOfflineDistributions(){
    if(!db || !navigator.onLine) {
        alert("No internet connection or DB not ready.");
        return;
    }
    const tx=db.transaction("distributions","readonly");
    const store=tx.objectStore("distributions");
    const getAll=store.getAll();
    getAll.onsuccess = function(){
        const distributions = getAll.result;
        if(distributions.length===0){ alert("No offline data to sync."); return; }

        distributions.forEach(d=>{
            const formData = new FormData();
            for(const k in d) formData.append(k,d[k]);
            fetch('process_distribution.php',{method:'POST',body:formData})
            .then(r=>r.json())
            .then(res=>{
                if(res.success){
                    const txDel=db.transaction("distributions","readwrite");
                    txDel.objectStore("distributions").delete(d.id);
                }
            }).catch(err=>console.error(err));
        });
        alert("Offline distributions synced.");
    }
}

document.getElementById('syncBtn')?.addEventListener('click', syncOfflineDistributions);

// Form submit
const form=document.getElementById('distributionForm');
if(form){
    form.addEventListener('submit', function(e){
        e.preventDefault();
        const btn=form.querySelector('button');
        const spinner=btn.querySelector('.spinner');
        btn.disabled=true; spinner.style.display='inline-block';

        const data={};
        new FormData(form).forEach((v,k)=>data[k]=v);

        if(!data.farmer_id || !data.rsbsa_no || !data.seed_type || !data.quantity){
            alert("Missing required fields.");
            btn.disabled=false; spinner.style.display='none';
            return;
        }

        if(navigator.onLine){
            fetch('process_distribution.php',{method:'POST',body:new FormData(form)})
            .then(r=>r.json())
            .then(d=>{
                btn.disabled=false; spinner.style.display='none';
                if(d.success){ alert(d.message); form.reset(); }
                else alert(d.error||'Error occurred');
            }).catch(err=>{
                btn.disabled=false; spinner.style.display='none';
                alert('Error! Check console.');
            });
        } else {
            saveOfflineDistribution(data);
            btn.disabled=false; spinner.style.display='none';
            form.reset();
        }
    });
}

// Offline autocomplete
const searchInput=document.getElementById('searchInput');
const autocompleteList=document.getElementById('autocompleteList');

searchInput?.addEventListener('input', function(){
    const val=this.value.toLowerCase();
    autocompleteList.innerHTML='';
    if(!val) return;

    if(!db) return;
    const tx=db.transaction('farmers','readonly');
    const store=tx.objectStore('farmers');
    const getAll=store.getAll();
    getAll.onsuccess = function(){
        const farmers = getAll.result;
        farmers.filter(f => f.first_name.toLowerCase().includes(val) || 
                            f.last_name.toLowerCase().includes(val) ||
                            f.rsbsa_no.includes(val))
               .slice(0,5)
               .forEach(f=>{
                   const item = document.createElement('a');
                   item.classList.add('list-group-item','list-group-item-action');
                   item.href='?farmer_id='+f.id;
                   item.textContent = f.first_name+' '+f.middle_name+' '+f.last_name+' ('+f.rsbsa_no+')';
                   autocompleteList.appendChild(item);
               });
    }
});
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
