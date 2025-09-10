<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Products</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2>Products</h2>
      <button id="openAddBtn" class="btn btn-primary">Add Product</button>
    </div>

    <div id="alertPlaceholder"></div>

    <table class="table table-bordered" id="productsTable">
      <thead>
        <tr>
          <th>ID</th><th>Name</th><th>Price</th><th>Stock</th><th>Actions</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>

    <!-- Form modal (simple) -->
    <div id="productForm" style="display:none; max-width:600px;">
      <h4 id="formTitle">Add Product</h4>
      <form id="productFormElement">
        <input type="hidden" name="_method" value="POST" id="formMethod">
        <input type="hidden" name="id" id="productId">
        <div class="mb-2">
          <label>Name</label>
          <input required class="form-control" name="name" id="name">
        </div>
        <div class="mb-2">
          <label>Description</label>
          <textarea class="form-control" name="description" id="description"></textarea>
        </div>
        <div class="mb-2">
          <label>Price</label>
          <input required type="number" step="0.01" class="form-control" name="price" id="price">
        </div>
        <div class="mb-2">
          <label>Stock</label>
          <input required type="number" class="form-control" name="stock" id="stock">
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-success">Save</button>
          <button type="button" id="cancelBtn" class="btn btn-secondary">Cancel</button>
        </div>
      </form>
    </div>

  </div>

<script>
const apiBase = '/api/products';
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

function showAlert(message, type = 'success') {
  const html = `<div class="alert alert-${type} alert-dismissible">${message}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
  document.getElementById('alertPlaceholder').innerHTML = html;
  setTimeout(()=> document.getElementById('alertPlaceholder').innerHTML = '', 3500);
}

async function fetchProducts() {
  const res = await fetch(apiBase);
  if (!res.ok) return showAlert('Failed to fetch products', 'danger');
  const data = await res.json();
  const rows = data.data.map(p => `
    <tr>
      <td>${p.id}</td>
      <td>${p.name}</td>
      <td>${p.price}</td>
      <td>${p.stock}</td>
      <td>
        <button class="btn btn-sm btn-primary" onclick="editProduct(${p.id})">Edit</button>
        <button class="btn btn-sm btn-danger" onclick="deleteProduct(${p.id})">Delete</button>
      </td>
    </tr>
  `).join('');
  document.querySelector('#productsTable tbody').innerHTML = rows;
}

function openForm(mode='create') {
  document.getElementById('productForm').style.display = 'block';
  document.getElementById('formTitle').innerText = mode === 'create' ? 'Add Product' : 'Edit Product';
}

function closeForm() {
  document.getElementById('productForm').style.display = 'none';
  document.getElementById('productFormElement').reset();
  document.getElementById('productId').value = '';
  document.getElementById('formMethod').value = 'POST';
}

document.getElementById('openAddBtn').addEventListener('click', () => {
  openForm('create');
});

document.getElementById('cancelBtn').addEventListener('click', () => {
  closeForm();
});

document.getElementById('productFormElement').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('productId').value;
  const method = id ? 'PUT' : 'POST';
  const url = id ? `${apiBase}/${id}` : apiBase;

  const payload = {
    name: document.getElementById('name').value.trim(),
    description: document.getElementById('description').value.trim(),
    price: document.getElementById('price').value,
    stock: document.getElementById('stock').value,
  };

  try {
    const res = await fetch(url, {
      method: method,
      headers: {
        'Content-Type':'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'Accept':'application/json'
      },
      body: JSON.stringify(payload)
    });

    if (!res.ok) {
      const err = await res.json();
      // show first error if validation fails
      if (err.errors) {
        const first = Object.values(err.errors)[0][0];
        return showAlert(first, 'danger');
      }
      return showAlert('Failed to save', 'danger');
    }

    const data = await res.json();
    showAlert('Saved successfully');
    closeForm();
    fetchProducts();
  } catch (error) {
    showAlert('Network error', 'danger');
  }
});

async function editProduct(id) {
  const res = await fetch(`${apiBase}/${id}`);
  if (!res.ok) return showAlert('Failed to load product', 'danger');
  const data = await res.json();
  const p = data.data;
  document.getElementById('productId').value = p.id;
  document.getElementById('name').value = p.name;
  document.getElementById('description').value = p.description;
  document.getElementById('price').value = p.price;
  document.getElementById('stock').value = p.stock;
  openForm('edit');
}

async function deleteProduct(id) {
  if (!confirm('Are you sure to delete?')) return;
  try {
    const res = await fetch(`${apiBase}/${id}`, {
      method: 'DELETE',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json'
      }
    });
    if (!res.ok) {
      const err = await res.json();
      return showAlert(err.message || 'Failed to delete', 'danger');
    }
    showAlert('Deleted successfully');
    fetchProducts();
  } catch (err) {
    showAlert('Network error', 'danger');
  }
}

// init
fetchProducts();
</script>
</body>
</html>
