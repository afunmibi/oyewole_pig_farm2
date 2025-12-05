<?php
require_once __DIR__ . '/check_auth.php';
// Admin dashboard page — uses the existing API endpoints to manage products
$apiBase = dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/api.php';
$apiBase = str_replace('\\', '/', $apiBase);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard - Oyewole Farms</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-2xl shadow-xl p-8 mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-4xl font-bold mb-2">📊 Admin Dashboard</h1>
                    <p class="text-blue-100">Manage your products efficiently</p>
                </div>
                <div class="flex gap-3">
                    <a href="logout.php" class="px-6 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-semibold transition-colors">🚪 Logout</a>
                    <a href="../index.html" class="px-6 py-3 bg-blue-500 hover:bg-blue-600 text-white rounded-lg font-semibold transition-colors">🛍️ View Store</a>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="flex flex-wrap gap-4">
                <button id="refreshBtn" class="flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition-colors">🔄 Refresh</button>
                <a href="add-product.php" class="flex items-center gap-2 px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold transition-colors">➕ Add Product</a>
                <a href="edit-product.php" class="flex items-center gap-2 px-6 py-3 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-semibold transition-colors">✏️ Edit Products</a>
            </div>
        </div>

        <!-- Message Area -->
        <div id="msg" class="mb-6"></div>

        <!-- Products Table -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table id="productsTable" class="w-full">
                    <thead class="bg-gray-100 border-b-2 border-gray-200">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">ID</th>
                            <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Image</th>
                            <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Name</th>
                            <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Price</th>
                            <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Qty</th>
                            <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Available</th>
                            <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-gradient-to-r from-blue-600 to-blue-700 text-white p-6 border-b border-blue-800">
                <h3 id="modalTitle" class="text-2xl font-bold">Edit Product</h3>
            </div>
            <form id="modalForm" class="p-6 space-y-4">
                <input type="hidden" name="id" id="m_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Name</label>
                        <input id="m_name" name="name" class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Price (₦)</label>
                        <input id="m_price" name="price" type="number" step="0.01" class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Description</label>
                    <textarea id="m_description" name="description" rows="3" class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Qty</label>
                        <input id="m_qty" name="qty" type="number" class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Available</label>
                        <select id="m_available" name="available" class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                            <option value="available">Available</option>
                            <option value="not available">Not Available</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Image</label>
                        <input id="m_image" name="image" type="file" class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="flex gap-4 justify-end pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeModal()" class="px-6 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-semibold transition-colors">Cancel</button>
                    <button type="submit" class="px-6 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold transition-colors">Save</button>
                </div>
            </form>
            <div id="modalMsg" class="px-6 pb-6 text-sm font-semibold"></div>
        </div>
    </div>
<script>
const API = location.pathname.replace('/admin/dashboard.php','') + '/api.php';

async function load(){
    const t = document.querySelector('#productsTable tbody');
    t.innerHTML = '<tr><td colspan="7" class="px-6 py-8 text-center text-gray-500">Loading...</td></tr>';
    try{
        const res = await fetch(API);
        const data = await res.json();
        const products = data.products || [];
        if(products.length === 0){
            t.innerHTML = '<tr><td colspan="7" class="px-6 py-8 text-center text-gray-500">No products found</td></tr>';
            return;
        }
        t.innerHTML = products.map(p=>{
            let img = '';
            if(p.image){
                const base = location.pathname.replace('/admin/dashboard.php','');
                const url = (p.image.startsWith('http') ? p.image : base + '/' + p.image);
                img = `<img src="${url}" class="w-16 h-16 object-cover rounded-lg" onerror="this.src='${base}/assets/no-image.svg'">`;
            }
            const statusColor = p.available === 'available' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700';
            const statusText = p.available === 'available' ? '✓ Available' : '✗ Not Available';
            return `<tr class="border-b border-gray-200 hover:bg-gray-50">
                <td class="px-6 py-4 text-sm text-gray-700">${p.id}</td>
                <td class="px-6 py-4">${img}</td>
                <td class="px-6 py-4 font-semibold text-gray-800">${p.name}</td>
                <td class="px-6 py-4 text-emerald-600 font-bold">₦${(parseFloat(p.price)||0).toLocaleString()}</td>
                <td class="px-6 py-4 text-gray-700">${p.qty||0}</td>
                <td class="px-6 py-4"><span class="px-3 py-1 rounded-full text-xs font-semibold ${statusColor}">${statusText}</span></td>
                <td class="px-6 py-4 space-x-2">
                    <button onclick="edit(${p.id})" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition-colors">Edit</button>
                    <button onclick="confirmDelete(${p.id}, '${p.name.replace(/'/g, "\\\'")}') " class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold transition-colors">Delete</button>
                </td>
            </tr>`;
        }).join('');
    }catch(e){
        document.getElementById('msg').innerHTML = '<div class="bg-red-50 text-red-700 p-4 rounded-lg border border-red-200">⚠️ Error loading products: '+e.message+'</div>';
    }
}

function edit(id){
    openEditModal(id);
}

function confirmDelete(id, name){
    const modal = document.getElementById('deleteConfirmModal');
    if (!modal) {
        const m = document.createElement('div');
        m.id = 'deleteConfirmModal';
        m.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4';
        m.innerHTML = `<div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full">
            <div class="text-center mb-6">
                <div class="text-4xl mb-3">🗑️</div>
                <p class="text-gray-700">Delete product <strong id="delName"></strong>?</p>
                <p class="text-sm text-gray-500 mt-2">This action cannot be undone.</p>
            </div>
            <div class="flex gap-4">
                <button onclick="document.getElementById('deleteConfirmModal').remove()" class="flex-1 px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-lg font-semibold transition-colors">Cancel</button>
                <button onclick="doDelete(document.getElementById('delId').value)" class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg font-semibold transition-colors">Delete</button>
            </div>
            <input type="hidden" id="delId">
        </div>`;
        document.body.appendChild(m);
    }
    document.getElementById('delId').value = id;
    document.getElementById('delName').textContent = name;
}

async function doDelete(id){
    try{
        const res = await fetch(API+'?id='+id, { method: 'DELETE', credentials: 'same-origin' });
        const j = await res.json();
        if (res.ok) {
            document.getElementById('deleteConfirmModal').remove();
            document.getElementById('msg').innerHTML = '<div class="bg-emerald-50 text-emerald-700 p-4 rounded-lg border border-emerald-200">✓ Deleted successfully</div>';
            load();
        } else {
            alert(j.message || 'Error deleting');
        }
    } catch(e){ alert('Network error: '+e.message); }
}

document.getElementById('refreshBtn').addEventListener('click', load);
load();

function openEditModal(id){
    document.getElementById('modalMsg').textContent = '';
    const modal = document.getElementById('editModal');
    modal.classList.remove('hidden');
    fetch(API+'?id='+id)
        .then(r=>r.json())
        .then(data=>{
            const p = data.product || {};
            document.getElementById('m_id').value = p.id || '';
            document.getElementById('m_name').value = p.name || '';
            document.getElementById('m_description').value = p.description || '';
            document.getElementById('m_price').value = p.price || '';
            document.getElementById('m_qty').value = p.qty || '';
            document.getElementById('m_available').value = p.available || 'available';
        }).catch(e=>{ document.getElementById('modalMsg').textContent = 'Error loading product: '+e.message; });
}

function closeModal(){
    document.getElementById('editModal').classList.add('hidden');
}

document.getElementById('modalForm').addEventListener('submit', async function(e){
    e.preventDefault();
    const id = document.getElementById('m_id').value;
    const fd = new FormData();
    fd.append('id', id);
    fd.append('name', document.getElementById('m_name').value);
    fd.append('description', document.getElementById('m_description').value);
    fd.append('price', document.getElementById('m_price').value || '');
    fd.append('qty', document.getElementById('m_qty').value || '');
    fd.append('available', document.getElementById('m_available').value);
    const fileInput = document.getElementById('m_image');
    if (fileInput.files && fileInput.files[0]) fd.append('image', fileInput.files[0]);
    fd.append('_method','PUT');
    try{
        const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
        const j = await res.json();
        if (res.ok) {
            document.getElementById('modalMsg').textContent = '✓ Saved successfully';
            document.getElementById('modalMsg').className = 'px-6 pb-6 text-sm font-semibold text-emerald-600';
            load();
            setTimeout(closeModal, 800);
        } else {
            document.getElementById('modalMsg').textContent = j.message || 'Error saving';
            document.getElementById('modalMsg').className = 'px-6 pb-6 text-sm font-semibold text-red-600';
        }
    }catch(e){ document.getElementById('modalMsg').textContent = 'Network error: '+e.message; document.getElementById('modalMsg').className = 'px-6 pb-6 text-sm font-semibold text-red-600'; }
});
</script>
</body>
</html>