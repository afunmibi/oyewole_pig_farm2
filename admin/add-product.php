<?php
require_once __DIR__ . '/check_auth.php';
// This page is now protected by server-side authentication check above
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Oyewole Farms</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-gradient-to-r from-emerald-600 to-emerald-700 text-white rounded-2xl shadow-xl p-8 mb-8 text-center">
            <h1 class="text-4xl font-bold mb-2">➕ Add Product</h1>
            <p class="text-emerald-100">Add a new product to your catalog</p>
        </div>

        <!-- Navigation -->
        <div class="flex flex-wrap justify-center gap-4 mb-8">
            <a href="dashboard.php" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition-colors">← Back to Dashboard</a>
            <a href="../index.html" class="px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white rounded-lg font-semibold transition-colors">🛍️ View Store</a>
        </div>

        <!-- Message Area -->
        <div id="message" class="hidden mb-6 p-4 rounded-lg border"></div>

        <!-- Form -->
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <form id="addProductForm" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-bold text-gray-700 mb-2">Product Name *</label>
                    <input type="text" id="name" name="name" required class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 transition-colors">
                </div>

                <div>
                    <label for="description" class="block text-sm font-bold text-gray-700 mb-2">Description</label>
                    <textarea id="description" name="description" rows="4" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 transition-colors"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="price" class="block text-sm font-bold text-gray-700 mb-2">Price (₦)</label>
                        <input type="number" id="price" name="price" step="0.01" min="0" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 transition-colors">
                    </div>

                    <div>
                        <label for="qty" class="block text-sm font-bold text-gray-700 mb-2">Quantity</label>
                        <input type="number" id="qty" name="qty" min="0" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 transition-colors">
                    </div>
                </div>

                <div>
                    <label for="available" class="block text-sm font-bold text-gray-700 mb-2">Availability</label>
                    <select id="available" name="available" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 transition-colors">
                        <option value="available">Available</option>
                        <option value="not available">Not Available</option>
                    </select>
                </div>

                <div>
                    <label for="image" class="block text-sm font-bold text-gray-700 mb-2">Product Image</label>
                    <div id="fileUploadArea" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-emerald-500 hover:bg-emerald-50 transition-all">
                        <svg class="w-12 h-12 mx-auto text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <p class="text-gray-700 font-semibold">Click to upload or drag and drop</p>
                        <p class="text-gray-500 text-sm">PNG, JPG, GIF, WebP up to 5MB</p>
                        <input type="file" id="image" name="image" accept="image/*" class="hidden">
                    </div>
                    <img id="imagePreview" class="hidden mt-4 max-w-sm max-h-64 rounded-lg border-2 border-emerald-500">
                </div>

                <div class="flex gap-4 pt-6">
                    <button type="submit" class="flex-1 px-6 py-3 bg-gradient-to-r from-emerald-600 to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 text-white font-bold rounded-lg transition-all duration-200 shadow-lg">✓ Add Product</button>
                    <button type="reset" class="flex-1 px-6 py-3 bg-gray-400 hover:bg-gray-500 text-white font-bold rounded-lg transition-colors">Clear</button>
                </div>
            </form>

            <div id="addLoading" class="hidden text-center py-6">
                <div class="inline-flex items-center gap-3">
                    <div class="w-5 h-5 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
                    <span class="text-emerald-600 font-semibold">Adding product...</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        const API_BASE_URL = 'http://localhost/dashboard/projects/oyewole_pig_farm2/api.php';

        function setupEventListeners() {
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
                fileUploadArea.classList.add('border-emerald-500', 'bg-emerald-50');
            });

            fileUploadArea.addEventListener('dragleave', function() {
                fileUploadArea.classList.remove('border-emerald-500', 'bg-emerald-50');
            });

            fileUploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('border-emerald-500', 'bg-emerald-50');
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
            };
            reader.readAsDataURL(file);
        }

        document.getElementById('addProductForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const addBtn = document.querySelector('button[type="submit"]');
            const addLoading = document.getElementById('addLoading');
            const messageDiv = document.getElementById('message');

            addBtn.disabled = true;
            addLoading.classList.remove('hidden');
            messageDiv.classList.add('hidden');

            const formData = new FormData();
            formData.append('name', document.getElementById('name').value.trim());
            formData.append('description', document.getElementById('description').value.trim());
            formData.append('price', document.getElementById('price').value || '');
            formData.append('qty', document.getElementById('qty').value || '');
            formData.append('available', document.getElementById('available').value);

            const imageFile = document.getElementById('image').files[0];
            if (imageFile) {
                formData.append('image', imageFile);
            }

            try {
                const response = await fetch(API_BASE_URL, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });

                const result = await response.json();

                if (response.ok) {
                    showMessage('✓ Product added successfully! Redirecting...', 'success');
                    setTimeout(() => {
                        location.href = 'dashboard.php';
                    }, 2000);
                } else {
                    showMessage(result.message || 'Error adding product', 'error');
                }
            } catch (error) {
                showMessage('Network error: ' + error.message, 'error');
            } finally {
                addBtn.disabled = false;
                addLoading.classList.add('hidden');
            }
        });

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

        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
        });
    </script>
</body>
</html>