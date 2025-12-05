<?php
require_once __DIR__ . '/check_auth.php';
// This page is now protected by server-side authentication check above
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Oyewole Farms</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-gradient-to-r from-amber-600 to-amber-700 text-white rounded-2xl shadow-xl p-8 mb-8 text-center">
            <h1 class="text-4xl font-bold mb-2">✏️ Edit Product</h1>
            <p class="text-amber-100">Update your product information</p>
        </div>

        <!-- Navigation -->
        <div class="flex flex-wrap justify-center gap-4 mb-8">
            <a href="dashboard.php" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition-colors">← Back to Dashboard</a>
            <a href="../index.html" class="px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white rounded-lg font-semibold transition-colors">🛍️ View Store</a>
        </div>

        <!-- Message Area -->
        <div id="message" class="hidden mb-6 p-4 rounded-lg border"></div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Product Selection -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-xl p-6 sticky top-8">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">📦 Select Product</h2>
                    
                    <input type="text" id="searchInput" placeholder="Search products..." class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-amber-500 mb-4 transition-colors">
                    
                    <div id="productsList" class="max-h-96 overflow-y-auto space-y-2 bg-gray-50 rounded-lg p-3">
                        <!-- Products will load here -->
                    </div>
                </div>
            </div>

            <!-- Edit Form -->
            <div id="editFormSection" class="lg:col-span-2 hidden">
                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <form id="editProductForm" enctype="multipart/form-data" class="space-y-6">
                        <input type="hidden" id="id" name="id">
                        
                        <div>
                            <label for="name" class="block text-sm font-bold text-gray-700 mb-2">Product Name *</label>
                            <input type="text" id="name" name="name" required class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-amber-500 transition-colors">
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-bold text-gray-700 mb-2">Description</label>
                            <textarea id="description" name="description" rows="4" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-amber-500 transition-colors"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label for="price" class="block text-sm font-bold text-gray-700 mb-2">Price (₦)</label>
                                <input type="number" id="price" name="price" step="0.01" min="0" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-amber-500 transition-colors">
                            </div>

                            <div>
                                <label for="qty" class="block text-sm font-bold text-gray-700 mb-2">Quantity</label>
                                <input type="number" id="qty" name="qty" min="0" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-amber-500 transition-colors">
                            </div>
                        </div>

                        <div>
                            <label for="available" class="block text-sm font-bold text-gray-700 mb-2">Availability</label>
                            <select id="available" name="available" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-amber-500 transition-colors">
                                <option value="available">Available</option>
                                <option value="not available">Not Available</option>
                            </select>
                        </div>

                        <div>
                            <label for="image" class="block text-sm font-bold text-gray-700 mb-2">Product Image</label>
                            <div id="fileUploadArea" class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center cursor-pointer hover:border-amber-500 hover:bg-amber-50 transition-all">
                                <svg class="w-10 h-10 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                                <p class="text-gray-700 font-semibold">Click to upload new image</p>
                                <input type="file" id="image" name="image" accept="image/*" class="hidden">
                            </div>
                            <div id="currentImageContainer" class="hidden mt-4">
                                <p class="text-sm font-semibold text-gray-700 mb-2">Current Image:</p>
                                <img id="currentImage" src="" alt="Current product image" class="w-32 h-32 object-cover rounded-lg border-2 border-amber-500">
                            </div>
                            <img id="imagePreview" class="hidden mt-4 max-w-sm max-h-64 rounded-lg border-2 border-amber-500">
                        </div>

                        <div class="flex gap-4 pt-6 border-t border-gray-200">
                            <button type="submit" class="flex-1 px-6 py-3 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white font-bold rounded-lg transition-all duration-200 shadow-lg">✓ Update Product</button>
                            <button type="button" class="flex-1 px-6 py-3 bg-gray-400 hover:bg-gray-500 text-white font-bold rounded-lg transition-colors" onclick="resetForm()">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const API_BASE_URL = 'http://localhost/dashboard/projects/oyewole_pig_farm2/api.php';
        let allProducts = [];
        let currentProductImage = null;

        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            setupEventListeners();
        });

        function setupEventListeners() {
            document.getElementById('searchInput').addEventListener('input', function(e) {
                filterProducts(e.target.value);
            });

            const fileInput = document.getElementById('image');
            const fileUploadArea = document.getElementById('fileUploadArea');

            fileUploadArea.addEventListener('click', function() {
                fileInput.click();
            });

            fileInput.addEventListener('change', function(e) {
                handleFileSelect(e);
            });

            fileUploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                fileUploadArea.classList.add('border-amber-500', 'bg-amber-50');
            });

            fileUploadArea.addEventListener('dragleave', function() {
                fileUploadArea.classList.remove('border-amber-500', 'bg-amber-50');
            });

            fileUploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('border-amber-500', 'bg-amber-50');
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    handleFileSelect({ target: fileInput });
                }
            });
        }

        function handleFileSelect(e) {
            const file = e.target.files[0];
            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showMessage('Please select a valid image file (JPG, PNG, GIF, or WebP).', 'error');
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                showMessage('File size must be less than 5MB.', 'error');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('imagePreview');
                preview.src = e.target.result;
                preview.classList.remove('hidden');
                document.getElementById('currentImageContainer').classList.add('hidden');
            };
            reader.readAsDataURL(file);
        }

        async function loadProducts() {
            const productsList = document.getElementById('productsList');
            productsList.innerHTML = '<div class="px-3 py-2 text-gray-500 text-center">Loading...</div>';
            
            try {
                const response = await fetch(API_BASE_URL, { credentials: 'same-origin' });
                const data = await response.json();
                allProducts = data.products || [];
                displayProducts(allProducts);
            } catch (error) {
                showMessage('Error loading products: ' + error.message, 'error');
            }
        }

        function displayProducts(products) {
            const productsList = document.getElementById('productsList');
            
            if (products.length === 0) {
                productsList.innerHTML = '<div class="px-3 py-2 text-gray-500 text-center">No products found</div>';
                return;
            }
            
            productsList.innerHTML = products.map(product => `
                <div class="product-item p-3 hover:bg-amber-50 cursor-pointer border-b border-gray-200 rounded transition-colors" data-id="${product.id}">
                    <div class="font-semibold text-gray-800">${product.name}</div>
                    <div class="text-sm text-gray-600">₦${(parseFloat(product.price) || 0).toLocaleString()} | Qty: ${parseInt(product.qty) || 0}</div>
                </div>
            `).join('');
            
            document.querySelectorAll('.product-item').forEach(item => {
                item.addEventListener('click', function() {
                    document.querySelectorAll('.product-item').forEach(i => i.classList.remove('bg-amber-100'));
                    this.classList.add('bg-amber-100');
                    const productId = this.getAttribute('data-id');
                    loadProductData(productId);
                });
            });
        }

        function filterProducts(searchTerm) {
            const filteredProducts = allProducts.filter(product =>
                product.name.toLowerCase().includes(searchTerm.toLowerCase())
            );
            displayProducts(filteredProducts);
        }

        async function loadProductData(productId) {
            try {
                const response = await fetch(`${API_BASE_URL}?id=${productId}`, { credentials: 'same-origin' });
                const data = await response.json();
                const product = data.product;
                
                document.getElementById('id').value = product.id;
                document.getElementById('name').value = product.name || '';
                document.getElementById('description').value = product.description || '';
                document.getElementById('price').value = product.price || '';
                document.getElementById('qty').value = product.qty || '';
                document.getElementById('available').value = product.available || 'available';
                
                currentProductImage = product.image;

                const baseUrl = API_BASE_URL.replace('/api.php', '');
                const placeholderUrl = `${baseUrl}/assets/no-image.svg`;
                let imageUrl = placeholderUrl;
                if (product.image) {
                    if (product.image.startsWith('http://') || product.image.startsWith('https://')) {
                        imageUrl = product.image;
                    } else {
                        imageUrl = `${baseUrl}/${product.image}`;
                    }
                }

                const currentImage = document.getElementById('currentImage');
                currentImage.src = imageUrl;
                currentImage.onerror = function() { this.src = placeholderUrl; };
                document.getElementById('currentImageContainer').classList.remove('hidden');
                document.getElementById('imagePreview').classList.add('hidden');
                document.getElementById('editFormSection').classList.remove('hidden');
                document.getElementById('editFormSection').scrollIntoView({ behavior: 'smooth' });
                
            } catch (error) {
                showMessage('Error loading product data: ' + error.message, 'error');
            }
        }

        document.getElementById('editProductForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const updateBtn = document.querySelector('button[type="submit"]');
            updateBtn.disabled = true;
            
            const formData = new FormData();
            formData.append('id', document.getElementById('id').value);
            formData.append('name', document.getElementById('name').value.trim());
            formData.append('description', document.getElementById('description').value.trim());
            formData.append('price', document.getElementById('price').value || '');
            formData.append('qty', document.getElementById('qty').value || '');
            formData.append('available', document.getElementById('available').value);
            
            const imageFile = document.getElementById('image').files[0];
            if (imageFile) {
                formData.append('image', imageFile);
            }
            
            formData.append('_method', 'PUT');

            try {
                const response = await fetch(API_BASE_URL, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });

                const result = await response.json();

                if (response.ok) {
                    showMessage('✓ Product updated successfully!', 'success');
                    loadProducts();
                    resetForm();
                } else {
                    showMessage(result.message || 'Error updating product', 'error');
                }
            } catch (error) {
                showMessage('Network error: ' + error.message, 'error');
            } finally {
                updateBtn.disabled = false;
            }
        });

        function resetForm() {
            document.getElementById('editProductForm').reset();
            document.getElementById('editFormSection').classList.add('hidden');
            document.getElementById('message').classList.add('hidden');
            document.getElementById('searchInput').value = '';
            document.getElementById('imagePreview').classList.add('hidden');
            document.getElementById('currentImageContainer').classList.add('hidden');
            document.querySelectorAll('.product-item').forEach(item => {
                item.classList.remove('bg-amber-100');
            });
            loadProducts();
        }

        function showMessage(message, type) {
            const messageDiv = document.getElementById('message');
            messageDiv.textContent = message;
            messageDiv.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'border-red-200', 'bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
            
            if (type === 'success') {
                messageDiv.classList.add('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
            } else {
                messageDiv.classList.add('bg-red-50', 'text-red-700', 'border', 'border-red-200');
            }
            
            if (type === 'success') {
                setTimeout(() => {
                    messageDiv.classList.add('hidden');
                }, 5000);
            }
            
            messageDiv.scrollIntoView({ behavior: 'smooth' });
        }
    </script>
</body>
</html>