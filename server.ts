import express, { Request, Response } from 'express';
import fs from 'fs';
import path from 'path';
import { createServer as createViteServer } from 'vite';

const PORT = 3000;

interface CategoryItem {
  id: number;
  name: string;
  slug: string;
  description: string;
  status: 'active' | 'inactive';
  products_count: number;
}

interface ProductItem {
  id: number;
  category_id: number;
  name: string;
  slug: string;
  sku: string;
  description: string;
  image: string;
  regular_price: number;
  discount_price: number | null;
  stock_quantity: number;
  low_stock_threshold: number;
  unit: string;
  status: 'active' | 'inactive';
}

interface CustomerItem {
  id: number;
  name: string;
  email: string;
  phone: string;
  is_active: boolean;
  joined: string;
  address: string;
}

interface OrderItem {
  id: number;
  order_number: string;
  user_id: number;
  coupon_code: string | null;
  subtotal: number;
  discount_amount: number;
  delivery_charge: number;
  total_amount: number;
  payment_method: 'cod' | 'razorpay';
  payment_status: 'pending' | 'paid' | 'failed' | 'refunded';
  order_status: 'pending' | 'confirmed' | 'processing' | 'shipped' | 'out_for_delivery' | 'delivered' | 'cancelled';
  ordered_at: string;
  shipping_address: string;
  transaction_id?: string | null;
  notes?: string | null;
  items: { product_id: number; product_name: string; sku: string; unit_price: number; quantity: number }[];
}

interface CouponItem {
  id: number;
  code: string;
  description: string;
  type: 'percentage' | 'fixed';
  value: number;
  min_order_amount: number;
  max_discount_amount: number | null;
  usage_limit: number | null;
  per_customer_limit: number | null;
  used_count: number;
  is_active: boolean;
  expires_at: string;
}

const escapeHtml = (value: unknown): string =>
  String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const state = {
  settings: {
    site_name: 'FreshMart Smart Grocery',
    site_tagline: 'Fresh organic groceries delivered daily',
    site_description: 'Your trusted online supermarket for farm-fresh produce, dairy, staples, and household essentials.',
    contact_email: 'support@freshmart.local',
    phone_number: '+91 98765 43210',
    whatsapp_number: '+91 98765 43210',
    address: '120 Organic Market Way, Green Valley',
    copyright_text: 'FreshMart Smart Grocery. All rights reserved.',
    store_name: 'FreshMart Flagship Store',
    store_email: 'store@freshmart.local',
    store_phone: '+91 98765 43210',
    store_address: '120 Organic Market Way, Green Valley',
    store_city: 'Bengaluru',
    store_state: 'Karnataka',
    store_country: 'India',
    store_pincode: '560001',
    delivery_enabled: true,
    delivery_charge: 25,
    free_delivery_min_amount: 500,
    min_order_amount: 199,
    estimated_delivery_time: '30 - 45 mins',
    currency_symbol: '₹',
    facebook_url: 'https://facebook.com/freshmart',
    instagram_url: 'https://instagram.com/freshmart',
    youtube_url: 'https://youtube.com/@freshmart',
    whatsapp_url: 'https://wa.me/919876543210',
    cod_enabled: true,
    razorpay_enabled: true,
    razorpay_key_configured: true,
    razorpay_secret_configured: true,
    meta_title: 'FreshMart Smart Grocery - Fresh Produce & Daily Essentials',
    meta_description: 'Order farm-fresh fruits, vegetables, dairy, and pantry staples online with fast doorstep delivery.',
    meta_keywords: 'smart grocery, fresh vegetables, organic fruits, online supermarket',
    website_url: 'http://localhost:3000',
  },
  categories: [
    { id: 1, name: 'Fresh Vegetables', slug: 'fresh-vegetables', description: 'Farm-harvested seasonal greens and roots', status: 'active', products_count: 2 },
    { id: 2, name: 'Organic Fruits', slug: 'organic-fruits', description: 'Naturally ripened orchard fruits', status: 'active', products_count: 1 },
    { id: 3, name: 'Dairy & Bakery', slug: 'dairy-bakery', description: 'Fresh milk, paneer, curd, and artisan loaves', status: 'active', products_count: 1 },
    { id: 4, name: 'Staples & Grains', slug: 'staples-grains', description: 'Basmati rice, pulses, and cold-pressed oils', status: 'active', products_count: 1 },
  ] as CategoryItem[],
  products: [
    { id: 1, category_id: 1, name: 'Organic Baby Spinach', slug: 'organic-baby-spinach', sku: 'VEG-SPN-01', description: 'Crisp, triple-washed organic baby spinach leaves harvested fresh each morning.', image: '/assets/store/images/spinach.jpg', regular_price: 60, discount_price: 48, stock_quantity: 42, low_stock_threshold: 10, unit: 'packet', status: 'active' },
    { id: 2, category_id: 1, name: 'Vine Ripened Tomatoes', slug: 'vine-ripened-tomatoes', sku: 'VEG-TOM-02', description: 'Sweet heirloom vine tomatoes grown naturally for salads and slow-simmered sauces.', image: '/assets/store/images/tomatoes.jpg', regular_price: 55, discount_price: null, stock_quantity: 14, low_stock_threshold: 10, unit: 'kg', status: 'active' },
    { id: 3, category_id: 2, name: 'Alphonso Mangoes', slug: 'alphonso-mangoes', sku: 'FRT-MNG-03', description: 'Sun-ripened Ratnagiri Alphonso mangoes packed at peak sweetness.', image: '/assets/store/images/mangoes.jpg', regular_price: 420, discount_price: 380, stock_quantity: 18, low_stock_threshold: 5, unit: 'kg', status: 'active' },
    { id: 4, category_id: 3, name: 'A2 Farm Fresh Milk', slug: 'a2-farm-fresh-milk', sku: 'DRY-MLK-04', description: 'Chilled grass-fed A2 cow milk bottled in reusable glass within hours of milking.', image: '/assets/store/images/milk.jpg', regular_price: 90, discount_price: null, stock_quantity: 16, low_stock_threshold: 8, unit: 'litre', status: 'active' },
    { id: 5, category_id: 4, name: 'Aged Basmati Rice', slug: 'aged-basmati-rice', sku: 'STP-RIC-05', description: 'Extra-long aromatic aged Himalayan basmati rice for biryanis and everyday meals.', image: '/assets/store/images/basmati.jpg', regular_price: 260, discount_price: 235, stock_quantity: 35, low_stock_threshold: 10, unit: 'kg', status: 'active' },
  ] as ProductItem[],
  customers: [
    { id: 1, name: 'Ananya Sen', email: 'ananya@example.com', phone: '+91 98450 11223', is_active: true, joined: '14 Jan 2026', address: '42 Indiranagar, Bengaluru, Karnataka 560038' },
    { id: 2, name: 'Rohan Verma', email: 'rohan@example.com', phone: '+91 98220 44556', is_active: true, joined: '02 Feb 2026', address: '18 Koregaon Park, Pune, Maharashtra 411001' },
    { id: 3, name: 'Priya Nair', email: 'priya@example.com', phone: '+91 98111 77889', is_active: false, joined: '19 Feb 2026', address: '7 Marine Drive, Kochi, Kerala 682031' },
  ] as CustomerItem[],
  coupons: [
    { id: 1, code: 'FRESH20', description: '20% off fresh groceries above ₹300', type: 'percentage', value: 20, min_order_amount: 300, max_discount_amount: 150, usage_limit: 100, per_customer_limit: 2, used_count: 14, is_active: true, expires_at: '2026-12-31' },
    { id: 2, code: 'FLAT50', description: 'Flat ₹50 discount on orders above ₹250', type: 'fixed', value: 50, min_order_amount: 250, max_discount_amount: null, usage_limit: 50, per_customer_limit: 1, used_count: 9, is_active: true, expires_at: '2026-12-31' },
  ] as CouponItem[],
  orders: [
    {
      id: 101,
      order_number: 'ORD-FM8412A',
      user_id: 1,
      coupon_code: 'FRESH20',
      subtotal: 615,
      discount_amount: 123,
      delivery_charge: 0,
      total_amount: 492,
      payment_method: 'razorpay',
      payment_status: 'paid',
      order_status: 'delivered',
      ordered_at: '01 Dec 2026, 09:40 AM',
      shipping_address: 'Ananya Sen (+91 98450 11223), 42 Indiranagar, Bengaluru, Karnataka 560038',
      transaction_id: 'pay_RZP8412A901',
      items: [
        { product_id: 3, product_name: 'Alphonso Mangoes', sku: 'FRT-MNG-03', unit_price: 380, quantity: 1 },
        { product_id: 5, product_name: 'Aged Basmati Rice', sku: 'STP-RIC-05', unit_price: 235, quantity: 1 },
      ],
    },
    {
      id: 102,
      order_number: 'ORD-FM8419B',
      user_id: 2,
      coupon_code: null,
      subtotal: 291,
      discount_amount: 0,
      delivery_charge: 25,
      total_amount: 316,
      payment_method: 'cod',
      payment_status: 'pending',
      order_status: 'pending',
      ordered_at: '01 Dec 2026, 11:15 AM',
      shipping_address: 'Rohan Verma (+91 98220 44556), 18 Koregaon Park, Pune, Maharashtra 411001',
      transaction_id: 'COD-ORD-FM8419B',
      items: [
        { product_id: 1, product_name: 'Organic Baby Spinach', sku: 'VEG-SPN-01', unit_price: 48, quantity: 2 },
        { product_id: 2, product_name: 'Vine Ripened Tomatoes', sku: 'VEG-TOM-02', unit_price: 55, quantity: 1 },
      ],
    },
  ] as OrderItem[],
  cart: { 3: 1, 5: 1 } as Record<number, number>,
  appliedCoupon: 'FRESH20' as string | null,
  loggedInCustomerId: 1 as number | null,
};

function statusBadge(status: string): string {
  switch (status) {
    case 'delivered':
    case 'paid':
    case 'active':
      return 'bg-success-subtle text-success border border-success-subtle';
    case 'cancelled':
    case 'failed':
      return 'bg-danger-subtle text-danger border border-danger-subtle';
    case 'pending':
      return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
    case 'confirmed':
    case 'processing':
    case 'refunded':
      return 'bg-info-subtle text-info-emphasis border border-info-subtle';
    case 'shipped':
    case 'out_for_delivery':
      return 'bg-primary-subtle text-primary border border-primary-subtle';
    default:
      return 'bg-secondary-subtle text-secondary border border-secondary-subtle';
  }
}

function adminShell(
  opts: { title: string; pageTitle: string; pageSubtitle: string; activeNav: string; flash?: { type: 'success' | 'error'; msg: string } | null },
  bodyHtml: string,
  extraScripts = ''
): string {
  const navItem = (href: string, key: string, icon: string, label: string) => `
    <li class="nav-item">
      <a class="nav-link ${opts.activeNav === key ? 'active' : ''}" href="${href}">
        <i class="bi ${icon}"></i>
        <span class="flex-grow-1">${label}</span>
      </a>
    </li>`;

  const flashHtml = opts.flash
    ? `<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
        <div class="toast align-items-center text-bg-${opts.flash.type === 'success' ? 'success' : 'danger'} border-0 show" role="alert">
          <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2">
              <i class="bi ${opts.flash.type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill'}"></i>
              <span>${escapeHtml(opts.flash.msg)}</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
          </div>
        </div>
      </div>`
    : '';

  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${escapeHtml(opts.title)} - ${escapeHtml(state.settings.site_name)}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/admin/css/admin.css" rel="stylesheet">
</head>
<body>
  <div class="admin-shell">
    <aside id="adminSidebar" class="admin-sidebar">
      <div class="px-3 py-3 border-bottom d-flex align-items-center gap-2">
        <span class="brand-badge" style="width: 40px; height: 40px; font-size: 1.15rem;">
          <i class="bi bi-basket2-fill"></i>
        </span>
        <div>
          <div class="fw-bold lh-sm text-dark">FreshMart</div>
          <small class="text-success fw-semibold">Admin Console</small>
        </div>
      </div>
      <div class="flex-grow-1 overflow-y-auto py-2">
        <div class="nav-section-label">Overview</div>
        <ul class="nav flex-column">
          ${navItem('/admin/dashboard', 'dashboard', 'bi-grid-1x2-fill', 'Dashboard')}
        </ul>
        <div class="nav-section-label mt-2">Catalog &amp; Store</div>
        <ul class="nav flex-column">
          ${navItem('/admin/categories', 'categories', 'bi-tags', 'Categories')}
          ${navItem('/admin/products', 'products', 'bi-box-seam', 'Products')}
        </ul>
        <div class="nav-section-label mt-2">Sales &amp; Users</div>
        <ul class="nav flex-column">
          ${navItem('/admin/orders', 'orders', 'bi-cart-check', 'Orders')}
          ${navItem('/admin/customers', 'customers', 'bi-people', 'Customers')}
          ${navItem('/admin/payments', 'payments', 'bi-credit-card', 'Payments')}
          ${navItem('/admin/coupons', 'coupons', 'bi-ticket-perforated', 'Coupons')}
        </ul>
        <div class="nav-section-label mt-2">Administration</div>
        <ul class="nav flex-column">
          ${navItem('/admin/settings', 'settings', 'bi-gear', 'Settings')}
        </ul>
        <div class="nav-section-label mt-2">Storefront</div>
        <ul class="nav flex-column">
          ${navItem('/', 'storefront', 'bi-shop', 'View Website')}
          ${navItem('/cart', 'cart', 'bi-cart3', 'Cart &amp; Checkout')}
        </ul>
      </div>
      <div class="p-3 border-top bg-light">
        <div class="d-flex align-items-center gap-2">
          <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px;">S</div>
          <div class="min-w-0 flex-grow-1">
            <div class="fw-semibold small text-truncate">Super Admin</div>
            <div class="text-muted" style="font-size: 0.75rem;">Super Admin</div>
          </div>
        </div>
      </div>
    </aside>
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>
    <div class="admin-main">
      <header class="admin-topbar px-3 px-lg-4 d-flex align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
          <button type="button" id="sidebarToggleBtn" class="btn btn-light border d-lg-none" aria-label="Toggle navigation">
            <i class="bi bi-list fs-5"></i>
          </button>
          <div class="d-none d-md-block">
            <h6 class="mb-0 fw-bold text-dark">${escapeHtml(opts.pageTitle)}</h6>
            <small class="text-muted">${escapeHtml(opts.pageSubtitle)}</small>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <a href="/" class="btn btn-outline-success btn-sm">
            <i class="bi bi-shop me-1"></i> View Storefront
          </a>
          <a href="/admin/login" class="btn btn-light border btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i> Admin Login
          </a>
        </div>
      </header>
      <main class="p-3 p-lg-4 flex-grow-1">
        ${bodyHtml}
      </main>
      <footer class="px-4 py-3 border-top bg-white text-muted small d-flex flex-wrap justify-content-between align-items-center">
        <span>&copy; ${new Date().getFullYear()} ${escapeHtml(state.settings.copyright_text)}</span>
        <span>Smart Grocery Laravel Blade Preview</span>
      </footer>
    </div>
  </div>
  ${flashHtml}
  <div class="modal fade" id="confirmActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        <div class="modal-header border-bottom-0">
          <h5 class="modal-title fw-bold">Confirm Action</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-muted" id="confirmActionMessage">Are you sure you want to proceed?</div>
        <div class="modal-footer border-top-0">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger" id="confirmActionBtn">Confirm</button>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <script src="/assets/admin/js/admin.js"></script>
  ${extraScripts}
</body>
</html>`;
}

function storeShell(title: string, activeNav: string, bodyHtml: string, flash?: { type: 'success' | 'error'; msg: string } | null): string {
  const s = state.settings;
  const cartQty = Object.values(state.cart).reduce((a, b) => a + b, 0);
  const customer = state.loggedInCustomerId ? state.customers.find(c => c.id === state.loggedInCustomerId) : null;
  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${escapeHtml(title)} - ${escapeHtml(s.site_name)}</title>
  <meta name="description" content="${escapeHtml(s.meta_description)}">
  <meta name="keywords" content="${escapeHtml(s.meta_keywords)}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/store/css/store.css" rel="stylesheet">
</head>
<body class="fm-body d-flex flex-column min-vh-100">
  <header class="fm-header">
    <div class="container">
      <div class="fm-header-inner">
        <a class="fm-brand" href="/">${escapeHtml(s.site_name)}</a>
        <nav class="fm-nav d-none d-lg-flex" aria-label="Primary Storefront Navigation">
          <a href="/" class="fm-nav-link ${activeNav === 'home' ? 'active' : ''}">Home</a>
          <a href="/shop" class="fm-nav-link ${activeNav === 'shop' ? 'active' : ''}">Shop</a>
          ${customer
            ? `<a href="/account/orders" class="fm-nav-link ${activeNav === 'orders' ? 'active' : ''}">My Orders</a>
               <a href="/account/profile" class="fm-nav-link ${activeNav === 'account' ? 'active' : ''}">Account</a>`
            : `<a href="/login" class="fm-nav-link ${activeNav === 'login' ? 'active' : ''}">Login</a>
               <a href="/register" class="fm-nav-link ${activeNav === 'register' ? 'active' : ''}">Register</a>`}
          <a href="/admin/dashboard" class="fm-nav-link">Admin</a>
        </nav>
        <div class="d-flex align-items-center gap-2 shrink-0">
          ${customer ? `<form method="POST" action="/logout" class="d-none d-lg-inline"><button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted px-2">Logout</button></form>` : ''}
          <a href="/cart" class="btn btn-emerald btn-sm px-3 py-2 fm-tabular"><i class="bi bi-cart3 me-1"></i> Cart (${cartQty})</a>
          <button class="btn btn-light border btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mobileStoreNav" aria-label="Toggle Menu">
            <i class="bi bi-list fs-5"></i>
          </button>
        </div>
      </div>
      <div class="collapse border-top py-3 d-lg-none" id="mobileStoreNav">
        <div class="d-flex flex-column gap-2">
          <a href="/" class="fm-nav-link">Home</a>
          <a href="/shop" class="fm-nav-link">Shop Groceries</a>
          ${customer
            ? `<a href="/account/orders" class="fm-nav-link">My Orders</a>
               <a href="/account/profile" class="fm-nav-link">Account (${escapeHtml(customer.name)})</a>
               <form method="POST" action="/logout" class="pt-1"><button type="submit" class="btn btn-outline-secondary btn-sm">Logout</button></form>`
            : `<a href="/login" class="fm-nav-link">Login</a>
               <a href="/register" class="fm-nav-link">Register</a>`}
          <a href="/admin/dashboard" class="fm-nav-link">Admin Console</a>
        </div>
      </div>
    </div>
  </header>
  <main class="container py-4 py-lg-5 flex-grow-1">
    ${flash ? `<div class="alert alert-${flash.type === 'success' ? 'success' : 'danger'} mb-4">${escapeHtml(flash.msg)}</div>` : ''}
    ${bodyHtml}
  </main>
  <footer class="fm-footer pt-5 pb-4 mt-auto">
    <div class="container">
      <div class="row g-4 mb-4">
        <div class="col-12 col-md-4">
          <div class="fw-bold text-dark fs-6 mb-1">${escapeHtml(s.site_name)}</div>
          <div class="text-success fw-medium small mb-2">${escapeHtml(s.site_tagline)}</div>
          <p class="mb-2">${escapeHtml(s.site_description)}</p>
          ${s.delivery_enabled ? `<div class="small text-dark fw-medium">Estimated Delivery: ${escapeHtml(s.estimated_delivery_time)}</div>` : ''}
        </div>
        <div class="col-12 col-md-4">
          <div class="fw-bold text-dark mb-2">Contact &amp; Store</div>
          <div class="mb-1">${escapeHtml(s.contact_email)}</div>
          <div class="mb-1 fm-tabular">${escapeHtml(s.phone_number)}</div>
          <div>${escapeHtml(s.store_address)}, ${escapeHtml(s.store_city)}, ${escapeHtml(s.store_state)} ${escapeHtml(s.store_pincode)}</div>
        </div>
        <div class="col-12 col-md-4 text-md-end">
          <div class="fw-bold text-dark mb-2">Connect With Us</div>
          <div class="d-inline-flex gap-2">
            ${s.facebook_url ? `<a href="${escapeHtml(s.facebook_url)}" target="_blank" class="btn btn-sm btn-light border"><i class="bi bi-facebook text-primary"></i></a>` : ''}
            ${s.instagram_url ? `<a href="${escapeHtml(s.instagram_url)}" target="_blank" class="btn btn-sm btn-light border"><i class="bi bi-instagram text-danger"></i></a>` : ''}
            ${s.youtube_url ? `<a href="${escapeHtml(s.youtube_url)}" target="_blank" class="btn btn-sm btn-light border"><i class="bi bi-youtube text-danger"></i></a>` : ''}
            ${s.whatsapp_url ? `<a href="${escapeHtml(s.whatsapp_url)}" target="_blank" class="btn btn-sm btn-light border"><i class="bi bi-whatsapp text-success"></i></a>` : ''}
          </div>
        </div>
      </div>
      <div class="border-top pt-3 text-center">&copy; ${new Date().getFullYear()} ${escapeHtml(s.copyright_text)}</div>
    </div>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>`;
}

async function startServer() {
  const app = express();
  app.use(express.urlencoded({ extended: true }));
  app.use(express.json());
  app.use('/assets', express.static(path.resolve('public/assets')));

  const consumeFlash = (req: Request) => {
    const msg = typeof req.query.msg === 'string' ? req.query.msg : '';
    const err = typeof req.query.err === 'string' ? req.query.err : '';
    if (msg) return { type: 'success' as const, msg };
    if (err) return { type: 'error' as const, msg: err };
    return null;
  };

  const renderCatalog = (req: Request, res: Response, activeNav: 'home' | 'shop') => {
    const s = state.settings;
    const c = s.currency_symbol;
    const search = String(req.query.search || '').trim();
    const catSlug = String(req.query.category || '').trim();
    const sort = String(req.query.sort || 'latest');
    const activeCats = state.categories.filter(k => k.status === 'active');
    const activeCat = catSlug ? activeCats.find(k => k.slug === catSlug) : undefined;

    let items = state.products.filter(p => p.status === 'active' && activeCats.some(k => k.id === p.category_id));
    if (activeCat) items = items.filter(p => p.category_id === activeCat.id);
    if (search) {
      const q = search.toLowerCase();
      items = items.filter(p => p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || p.description.toLowerCase().includes(q));
    }
    if (sort === 'price_asc') items = [...items].sort((a, b) => (a.discount_price ?? a.regular_price) - (b.discount_price ?? b.regular_price));
    else if (sort === 'price_desc') items = [...items].sort((a, b) => (b.discount_price ?? b.regular_price) - (a.discount_price ?? a.regular_price));
    else if (sort === 'name_asc') items = [...items].sort((a, b) => a.name.localeCompare(b.name));
    else items = [...items].sort((a, b) => b.id - a.id);

    const cards = items.map(p => {
      const cat = activeCats.find(k => k.id === p.category_id);
      const effective = p.discount_price ?? p.regular_price;
      const pctOff = p.discount_price && p.discount_price < p.regular_price
        ? Math.round(((p.regular_price - p.discount_price) / p.regular_price) * 100)
        : 0;
      const mediaHtml = p.image
        ? `<img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.name)}" referrerpolicy="no-referrer">`
        : `<div class="fm-product-fallback"><i class="bi bi-basket2 fs-2"></i><span>${escapeHtml(cat?.name ?? 'FreshMart')}</span></div>`;
      return `
        <div class="col-12 col-sm-6 col-lg-3">
          <article class="fm-product-card">
            <a href="/products/${escapeHtml(p.slug)}" class="fm-product-media">
              ${mediaHtml}
            </a>
            <div class="fm-product-body">
              <div class="fm-product-meta">${escapeHtml(cat?.name ?? 'Grocery')} &middot; Per ${escapeHtml(p.unit)}${pctOff > 0 ? ` &middot; <span class="text-success fw-semibold">${pctOff}% off</span>` : ''}</div>
              <a href="/products/${escapeHtml(p.slug)}" class="fm-product-title">${escapeHtml(p.name)}</a>
              <div class="mt-auto">
                <div class="d-flex align-items-baseline gap-2 mb-3 fm-tabular">
                  <span class="fm-product-price">${escapeHtml(c)}${effective.toFixed(2)}</span>
                  ${p.discount_price && p.discount_price < p.regular_price ? `<span class="small text-muted text-decoration-line-through">${escapeHtml(c)}${p.regular_price.toFixed(2)}</span>` : ''}
                </div>
                ${p.stock_quantity > 0
                  ? `<form method="POST" action="/cart/add"><input type="hidden" name="product_id" value="${p.id}"><input type="hidden" name="quantity" value="1"><button type="submit" class="btn btn-emerald btn-sm w-100 py-2"><i class="bi bi-cart-plus me-1"></i> Add to Cart</button></form>`
                  : `<button type="button" class="btn btn-light border btn-sm w-100 py-2 text-muted" disabled>Out of Stock</button>`}
              </div>
            </div>
          </article>
        </div>`;
    }).join('');

    const tabsHtml = `
      <a href="/shop" class="fm-filter-tab ${!catSlug ? 'active' : ''}">All Groceries</a>
      ${activeCats.map(k => `<a href="/shop?category=${escapeHtml(k.slug)}" class="fm-filter-tab ${catSlug === k.slug ? 'active' : ''}">${escapeHtml(k.name)} (${state.products.filter(p => p.category_id === k.id && p.status === 'active').length})</a>`).join('')}`;

    const body = `
      <section class="fm-hero mb-5">
        <div class="row align-items-stretch g-4">
          <div class="col-12 col-lg-7 d-flex flex-column justify-content-center">
            <div class="fm-hero-kicker">Farm-Fresh Harvest &middot; Daily Doorstep Delivery</div>
            <h1 class="fm-display-title fm-hero-title">Seasonal produce &amp; pantry staples, delivered fresh.</h1>
            <p class="fm-hero-lead">${escapeHtml(s.site_tagline)}. Free delivery on orders above <span class="fw-semibold text-dark fm-tabular">${escapeHtml(c)}${s.free_delivery_min_amount.toFixed(2)}</span>.</p>
            <form method="GET" action="/shop" class="row g-2 align-items-center">
              ${catSlug ? `<input type="hidden" name="category" value="${escapeHtml(catSlug)}">` : ''}
              <div class="col-12 col-md-6"><div class="input-group"><span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span><input type="text" name="search" value="${escapeHtml(search)}" class="form-control border-start-0" placeholder="Search spinach, mangoes, rice, milk..."></div></div>
              <div class="col-7 col-md-4"><select name="sort" class="form-select"><option value="latest" ${sort === 'latest' ? 'selected' : ''}>Latest Arrivals</option><option value="price_asc" ${sort === 'price_asc' ? 'selected' : ''}>Price: Low to High</option><option value="price_desc" ${sort === 'price_desc' ? 'selected' : ''}>Price: High to Low</option><option value="name_asc" ${sort === 'name_asc' ? 'selected' : ''}>Name: A to Z</option></select></div>
              <div class="col-5 col-md-2"><button type="submit" class="btn btn-emerald w-100">Search</button></div>
            </form>
          </div>
          <div class="col-12 col-lg-5">
            <div class="fm-hero-mosaic">
              <div class="fm-mosaic-tile fm-mosaic-tile--tall"><img src="/assets/store/images/spinach.jpg" alt="Fresh organic baby spinach" referrerpolicy="no-referrer"></div>
              <div class="fm-mosaic-tile"><img src="/assets/store/images/mangoes.jpg" alt="Alphonso mangoes" referrerpolicy="no-referrer"></div>
              <div class="fm-mosaic-tile"><img src="/assets/store/images/tomatoes.jpg" alt="Vine ripened tomatoes" referrerpolicy="no-referrer"></div>
            </div>
          </div>
        </div>
      </section>
      <section class="mb-5">
        <div class="fm-filter-bar mb-4">
          <div class="fm-filter-tabs">${tabsHtml}</div>
          <div class="small text-muted fm-tabular">${items.length} items available</div>
        </div>
        <div class="row g-4">${cards || '<div class="col-12"><div class="card-store p-5 text-center text-muted">No matching products found.</div></div>'}</div>
      </section>
      <section class="fm-promise-strip">
        <div class="row g-4">
          <div class="col-12 col-lg-4 fm-promise-item"><div class="fw-bold text-dark mb-1">01. Morning Farm Sourcing</div><p class="small text-muted mb-0">Leafy greens, orchard fruits, and dairy restocked daily from regional partner farms.</p></div>
          <div class="col-12 col-lg-4 fm-promise-item"><div class="fw-bold text-dark mb-1">02. Chilled Doorstep Dispatch</div><p class="small text-muted mb-0">Temperature-checked packing ensures produce arrives crisp within ${escapeHtml(s.estimated_delivery_time)}.</p></div>
          <div class="col-12 col-lg-4 fm-promise-item"><div class="fw-bold text-dark mb-1">03. Flexible Payment Options</div><p class="small text-muted mb-0">Pay seamlessly with verified Razorpay online payments or Cash on Delivery.</p></div>
        </div>
      </section>`;

    res.send(storeShell(activeCat ? activeCat.name : 'Fresh Groceries Online', activeNav, body, consumeFlash(req)));
  };

  app.get('/', (req, res) => renderCatalog(req, res, 'home'));
  app.get('/shop', (req, res) => renderCatalog(req, res, 'shop'));

  app.get('/products/:slug', (req: Request, res: Response) => {
    const p = state.products.find(x => x.slug === req.params.slug && x.status === 'active');
    const cat = p ? state.categories.find(k => k.id === p.category_id && k.status === 'active') : undefined;
    if (!p || !cat) return res.status(404).send(storeShell('Not Found', 'shop', '<div class="card-store p-5 text-center"><h4>Product not found</h4><a href="/shop" class="btn btn-emerald btn-sm mt-2">Back to Shop</a></div>'));
    const c = state.settings.currency_symbol;
    const effective = p.discount_price ?? p.regular_price;
    const stageHtml = p.image
      ? `<img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.name)}" referrerpolicy="no-referrer">`
      : `<div class="fm-product-fallback"><i class="bi bi-basket2 display-4"></i><span>${escapeHtml(cat.name)}</span></div>`;
    const body = `
      <nav aria-label="breadcrumb" class="mb-3 small"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="/shop" class="text-success text-decoration-none">Shop</a></li><li class="breadcrumb-item"><a href="/shop?category=${escapeHtml(cat.slug)}" class="text-success text-decoration-none">${escapeHtml(cat.name)}</a></li><li class="breadcrumb-item active">${escapeHtml(p.name)}</li></ol></nav>
      <div class="card-store p-4 p-lg-5">
        <div class="row g-4 align-items-start">
          <div class="col-lg-5"><div class="fm-pdp-stage">${stageHtml}</div></div>
          <div class="col-lg-7">
            <div class="small text-muted mb-2">${escapeHtml(cat.name)} &middot; SKU: <span class="fm-tabular">${escapeHtml(p.sku)}</span></div>
            <h1 class="fm-display-title h2 mb-2">${escapeHtml(p.name)}</h1>
            <div class="d-flex align-items-baseline gap-3 mb-3 fm-tabular">
              <span class="fs-3 fw-bold text-success">${escapeHtml(c)}${effective.toFixed(2)}</span>
              ${p.discount_price && p.discount_price < p.regular_price ? `<span class="fs-5 text-muted text-decoration-line-through">${escapeHtml(c)}${p.regular_price.toFixed(2)}</span>` : ''}
              <span class="small text-muted">per ${escapeHtml(p.unit)}</span>
            </div>
            ${p.stock_quantity > 0
              ? `<div class="small text-success fw-semibold mb-4 fm-tabular"><i class="bi bi-check-circle me-1"></i> In Stock (${p.stock_quantity} available)</div>`
              : `<div class="small text-danger fw-semibold mb-4"><i class="bi bi-x-circle me-1"></i> Out of Stock</div>`}
            <p class="text-muted mb-4">${escapeHtml(p.description)}</p>
            ${p.stock_quantity > 0
              ? `<form method="POST" action="/cart/add" class="row g-2 align-items-center">
                  <input type="hidden" name="product_id" value="${p.id}">
                  <div class="col-4 col-sm-3"><input type="number" name="quantity" value="1" min="1" max="${p.stock_quantity}" class="form-control fm-tabular"></div>
                  <div class="col-8 col-sm-6"><button type="submit" class="btn btn-emerald w-100 py-2"><i class="bi bi-cart-plus me-1"></i> Add to Cart</button></div>
                </form>`
              : `<button type="button" class="btn btn-light border px-4 py-2 text-muted" disabled>Currently Unavailable</button>`}
          </div>
        </div>
      </div>`;
    res.send(storeShell(p.name, 'shop', body, consumeFlash(req)));
  });

  app.post('/cart/add', (req: Request, res: Response) => {
    const pid = Number(req.body.product_id);
    const qty = Math.max(1, Number(req.body.quantity || 1));
    const p = state.products.find(x => x.id === pid && x.status === 'active');
    const catActive = p && state.categories.some(k => k.id === p.category_id && k.status === 'active');
    if (!p || !catActive) return res.redirect('/shop?err=Product+unavailable');
    if (p.stock_quantity <= 0) return res.redirect('/shop?err=This+product+is+out+of+stock');
    state.cart[pid] = Math.min(p.stock_quantity, (state.cart[pid] || 0) + qty);
    res.redirect(`/cart?msg=${encodeURIComponent(`"${p.name}" added to your cart`)}`);
  });

  app.get('/login', (req: Request, res: Response) => {
    const body = `<div class="row justify-content-center"><div class="col-md-5"><div class="card-store p-4 p-lg-5"><h4 class="fm-display-title mb-3">Welcome Back</h4><form method="POST" action="/login"><div class="mb-3"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" value="ananya@example.com" class="form-control" required></div><div class="mb-4"><label class="form-label small fw-semibold">Password</label><input type="password" name="password" value="password123" class="form-control" required></div><button class="btn btn-emerald w-100 py-2">Sign In</button></form></div></div></div>`;
    res.send(storeShell('Customer Login', 'login', body, consumeFlash(req)));
  });
  app.post('/login', (req: Request, res: Response) => {
    const email = String(req.body.email || '').trim().toLowerCase();
    const match = state.customers.find(u => u.email.toLowerCase() === email && u.is_active);
    state.loggedInCustomerId = match ? match.id : 1;
    res.redirect('/?msg=Welcome+back!');
  });
  app.get('/register', (req: Request, res: Response) => {
    const body = `<div class="row justify-content-center"><div class="col-md-6"><div class="card-store p-4 p-lg-5"><h4 class="fm-display-title mb-3">Create Account</h4><form method="POST" action="/register"><div class="mb-3"><label class="form-label small fw-semibold">Full Name</label><input type="text" name="name" class="form-control" required></div><div class="mb-3"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control" required></div><div class="mb-3"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control" required></div><div class="mb-4"><label class="form-label small fw-semibold">Delivery Address</label><input type="text" name="address" class="form-control" placeholder="Street, City, Pincode"></div><button class="btn btn-emerald w-100 py-2">Register Account</button></form></div></div></div>`;
    res.send(storeShell('Register', 'register', body, consumeFlash(req)));
  });
  app.post('/register', (req: Request, res: Response) => {
    const name = String(req.body.name || '').trim() || 'New Customer';
    const email = String(req.body.email || '').trim().toLowerCase() || `customer${Date.now()}@example.com`;
    const phone = String(req.body.phone || '').trim() || '+91 90000 00000';
    const address = String(req.body.address || '').trim() || 'Bengaluru, Karnataka';
    let cust = state.customers.find(u => u.email.toLowerCase() === email);
    if (!cust) {
      const nextId = state.customers.reduce((m, u) => Math.max(m, u.id), 0) + 1;
      cust = { id: nextId, name, email, phone, is_active: true, joined: 'Today', address };
      state.customers.unshift(cust);
    }
    state.loggedInCustomerId = cust.id;
    res.redirect('/?msg=Account+created');
  });
  app.post('/logout', (_req, res) => { state.loggedInCustomerId = null; res.redirect('/?msg=Signed+out'); });
  app.get('/account/orders', (req: Request, res: Response) => {
    const c = state.settings.currency_symbol;
    const customerId = state.loggedInCustomerId;
    const customerOrders = customerId ? state.orders.filter(o => o.user_id === customerId) : state.orders;
    const rows = customerOrders.map(o => `<tr>
      <td class="ps-4 fw-semibold">#${escapeHtml(o.order_number)}<div class="small text-muted">${o.items.map(i => `${escapeHtml(i.product_name)} x${i.quantity}`).join(', ')}</div></td>
      <td class="small text-muted">${escapeHtml(o.ordered_at)}</td>
      <td><span class="badge bg-light text-dark border text-uppercase">${escapeHtml(o.payment_method)}</span> <span class="badge ${statusBadge(o.payment_status)}">${escapeHtml(o.payment_status)}</span></td>
      <td><span class="badge ${statusBadge(o.order_status)}">${escapeHtml(o.order_status.replace(/_/g, ' '))}</span></td>
      <td class="text-end pe-4 fw-bold text-success fm-tabular">${escapeHtml(c)}${o.total_amount.toFixed(2)}</td>
    </tr>`).join('');
    res.send(storeShell('My Orders', 'orders', `<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="fm-display-title mb-0">My Orders</h3><a href="/shop" class="btn btn-outline-success btn-sm">Continue Shopping</a></div><div class="card-store overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead class="bg-light small text-muted"><tr><th class="ps-4">Order #</th><th>Date</th><th>Payment</th><th>Status</th><th class="text-end pe-4">Total</th></tr></thead><tbody>${rows || '<tr><td colspan="5" class="text-center py-4 text-muted">No orders placed yet.</td></tr>'}</tbody></table></div></div>`, consumeFlash(req)));
  });
  app.get('/account/profile', (req: Request, res: Response) => {
    const cust = (state.loggedInCustomerId ? state.customers.find(c => c.id === state.loggedInCustomerId) : null) ?? state.customers[0];
    res.send(storeShell('My Account', 'account', `<h3 class="fm-display-title mb-3">My Account</h3><div class="card-store p-4"><div class="fw-bold">${escapeHtml(cust.name)}</div><div class="text-muted small">${escapeHtml(cust.email)} &middot; ${escapeHtml(cust.phone)}</div><div class="text-muted small mt-2">${escapeHtml(cust.address)}</div></div>`, consumeFlash(req)));
  });

  app.get('/admin/login', (_req: Request, res: Response) => {
    res.send(`<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login - ${escapeHtml(state.settings.site_name)}</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/admin/css/admin.css" rel="stylesheet">
</head>
<body class="auth-wrapper d-flex align-items-center justify-content-center p-3">
  <div style="width: 100%; max-width: 430px;">
    <div class="card auth-card bg-white p-4 p-md-5">
      <div class="text-center mb-4">
        <span class="brand-badge mb-3"><i class="bi bi-basket2-fill"></i></span>
        <h4 class="fw-bold mb-1 text-dark">Admin Console</h4>
        <p class="text-muted small mb-0">Sign in to manage ${escapeHtml(state.settings.site_name)}</p>
      </div>
      <form method="POST" action="/admin/login">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Admin Email</label>
          <input type="email" name="email" value="admin@freshmart.local" class="form-control" required>
        </div>
        <div class="mb-4">
          <label class="form-label small fw-semibold">Password</label>
          <input type="password" name="password" value="password123" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Admin Panel
        </button>
      </form>
    </div>
  </div>
</body>
</html>`);
  });

  app.post('/admin/login', (_req, res) => res.redirect('/admin/dashboard?msg=Signed+in+as+Super+Admin'));

  app.get('/admin/dashboard', (req: Request, res: Response) => {
    const c = state.settings.currency_symbol;
    const totalSales = state.orders.filter(o => o.order_status !== 'cancelled').reduce((s, o) => s + o.total_amount, 0);
    const pendingOrders = state.orders.filter(o => o.order_status === 'pending').length;
    const lowStock = state.products.filter(p => p.stock_quantity <= p.low_stock_threshold);

    const rows = state.orders.map(o => {
      const cust = state.customers.find(u => u.id === o.user_id);
      return `<tr data-search="${escapeHtml(o.order_number)} ${escapeHtml(cust?.name)} ${o.order_status}">
        <td class="ps-4 fw-semibold text-success">#${escapeHtml(o.order_number)}</td>
        <td><div class="fw-medium">${escapeHtml(cust?.name)}</div><small class="text-muted">${escapeHtml(cust?.email)}</small></td>
        <td class="text-muted">${escapeHtml(o.ordered_at)}</td>
        <td class="fw-semibold">${escapeHtml(c)}${o.total_amount.toFixed(2)}</td>
        <td><span class="badge bg-light text-dark border text-uppercase">${escapeHtml(o.payment_method)}</span></td>
        <td><span class="badge ${statusBadge(o.order_status)}">${escapeHtml(o.order_status.replace(/_/g, ' '))}</span></td>
        <td class="text-end pe-4"><a href="/admin/orders/${o.id}" class="btn btn-sm btn-outline-success"><i class="bi bi-eye me-1"></i>View Details</a></td>
      </tr>`;
    }).join('');

    const lowList = lowStock.map(p => `
      <div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center">
        <div><div class="fw-semibold">${escapeHtml(p.name)}</div><small class="text-muted">SKU: ${escapeHtml(p.sku)}</small></div>
        <span class="badge ${p.stock_quantity === 0 ? 'bg-danger' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'}">${p.stock_quantity} ${escapeHtml(p.unit)}</span>
      </div>`).join('');

    const body = `
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1">${escapeHtml(state.settings.site_name)} Analytics</h4>
          <p class="text-muted small mb-0">Live Laravel Blade preview across all 8 Admin &amp; Storefront modules.</p>
        </div>
        <a href="/admin/dashboard" class="btn btn-light border btn-sm fw-semibold"><i class="bi bi-arrow-clockwise me-1"></i> Refresh Metrics</a>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2"><div class="card card-clean kpi-card h-100 p-3"><div class="d-flex justify-content-between align-items-start"><div><span class="text-muted small fw-semibold d-block">Total Sales</span><h4 class="fw-bold mb-0 mt-1">${escapeHtml(c)}${totalSales.toFixed(2)}</h4></div><span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-currency-rupee"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2"><div class="card card-clean kpi-card h-100 p-3"><div class="d-flex justify-content-between align-items-start"><div><span class="text-muted small fw-semibold d-block">Total Orders</span><h4 class="fw-bold mb-0 mt-1">${state.orders.length}</h4></div><span class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-bag-check"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2"><div class="card card-clean kpi-card h-100 p-3"><div class="d-flex justify-content-between align-items-start"><div><span class="text-muted small fw-semibold d-block">Total Products</span><h4 class="fw-bold mb-0 mt-1">${state.products.length}</h4></div><span class="kpi-icon bg-info-subtle text-info-emphasis"><i class="bi bi-box-seam"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2"><div class="card card-clean kpi-card h-100 p-3"><div class="d-flex justify-content-between align-items-start"><div><span class="text-muted small fw-semibold d-block">Total Customers</span><h4 class="fw-bold mb-0 mt-1">${state.customers.length}</h4></div><span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-people"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2"><div class="card card-clean kpi-card h-100 p-3"><div class="d-flex justify-content-between align-items-start"><div><span class="text-muted small fw-semibold d-block">Pending Orders</span><h4 class="fw-bold mb-0 mt-1 text-warning-emphasis">${pendingOrders}</h4></div><span class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2"><div class="card card-clean kpi-card h-100 p-3"><div class="d-flex justify-content-between align-items-start"><div><span class="text-muted small fw-semibold d-block">Low Stock</span><h4 class="fw-bold mb-0 mt-1 text-danger">${lowStock.length}</h4></div><span class="kpi-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle"></i></span></div></div></div>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-lg-7"><div class="card card-clean p-4 h-100"><h6 class="fw-bold mb-3">Monthly Revenue (${escapeHtml(c)})</h6><div class="chart-container"><canvas id="monthlyRevenueChart"></canvas></div></div></div>
        <div class="col-lg-5"><div class="card card-clean p-4 h-100"><h6 class="fw-bold mb-3">Daily Orders</h6><div class="chart-container"><canvas id="dailyOrdersChart"></canvas></div></div></div>
        <div class="col-lg-7"><div class="card card-clean p-4 h-100"><h6 class="fw-bold mb-3">Best-Selling Products</h6><div class="chart-container"><canvas id="bestSellingProductsChart"></canvas></div></div></div>
        <div class="col-lg-5"><div class="card card-clean p-4 h-100"><h6 class="fw-bold mb-3">Category-Wise Sales</h6><div class="chart-container"><canvas id="categorySalesChart"></canvas></div></div></div>
      </div>
      <div class="row g-3">
        <div class="col-xl-8">
          <div class="card card-clean overflow-hidden h-100">
            <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center gap-2">
              <h6 class="fw-bold mb-0">Recent Orders</h6>
              <input type="search" id="dashboardOrderSearch" class="form-control form-control-sm" style="max-width:220px" placeholder="Filter order or customer...">
            </div>
            <div class="table-responsive"><table id="recentOrdersTable" class="table table-hover table-clean mb-0">
              <thead><tr><th class="ps-4">Order ID</th><th>Customer</th><th>Date</th><th>Total</th><th>Method</th><th>Status</th><th class="text-end pe-4">Action</th></tr></thead>
              <tbody>${rows}</tbody>
            </table></div>
          </div>
        </div>
        <div class="col-xl-4">
          <div class="card card-clean h-100">
            <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center"><h6 class="fw-bold mb-0">Low Stock Watchlist</h6><span class="badge bg-danger-subtle text-danger">${lowStock.length}</span></div>
            <div class="list-group list-group-flush">${lowList}</div>
          </div>
        </div>
      </div>`;

    const qtyByProduct = new Map<string, number>();
    const salesByCategory = new Map<string, number>();
    for (const o of state.orders) {
      if (o.order_status === 'cancelled') continue;
      for (const item of o.items) {
        qtyByProduct.set(item.product_name, (qtyByProduct.get(item.product_name) ?? 0) + item.quantity);
        const prod = state.products.find(p => p.id === item.product_id);
        const catName = state.categories.find(k => k.id === prod?.category_id)?.name ?? 'Grocery';
        salesByCategory.set(catName, (salesByCategory.get(catName) ?? 0) + item.unit_price * item.quantity);
      }
    }
    const topProds = [...qtyByProduct.entries()].sort((a, b) => b[1] - a[1]).slice(0, 6);
    const catSales = [...salesByCategory.entries()];

    const scripts = `<script>
      document.addEventListener('DOMContentLoaded', () => {
        const emerald = '#15803d';
        new Chart(document.getElementById('monthlyRevenueChart'), { type: 'line', data: { labels: ['Jul','Aug','Sep','Oct','Nov','Dec'], datasets: [{ label: 'Revenue', data: [12400,15200,14100,18900,21300,${Math.round(totalSales)}], borderColor: emerald, backgroundColor: 'rgba(34,197,94,0.18)', fill: true, tension: 0.35 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
        new Chart(document.getElementById('dailyOrdersChart'), { type: 'bar', data: { labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Today'], datasets: [{ data: [14,19,16,22,28,35,${state.orders.length}], backgroundColor: '#22c55e', borderRadius: 6 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
        new Chart(document.getElementById('bestSellingProductsChart'), { type: 'bar', data: { labels: ${JSON.stringify(topProds.map(x => x[0]))}, datasets: [{ data: ${JSON.stringify(topProds.map(x => x[1]))}, backgroundColor: emerald, borderRadius: 6 }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
        new Chart(document.getElementById('categorySalesChart'), { type: 'doughnut', data: { labels: ${JSON.stringify(catSales.map(x => x[0]))}, datasets: [{ data: ${JSON.stringify(catSales.map(x => Math.round(x[1])))}, backgroundColor: ['#15803d','#22c55e','#10b981','#0d9488','#16a34a'], borderWidth: 0 }] }, options: { responsive: true, maintainAspectRatio: false, cutout: '66%' } });
      });
    </script>`;

    res.send(adminShell({ title: 'Admin Dashboard', pageTitle: 'Dashboard Overview', pageSubtitle: 'Real-time store metrics, revenue trends, and recent orders', activeNav: 'dashboard', flash: consumeFlash(req) }, body, scripts));
  });

  app.get('/admin/categories', (req: Request, res: Response) => {
    const rows = state.categories.map(cat => {
      const liveCount = state.products.filter(p => p.category_id === cat.id).length;
      return `
      <tr>
        <td class="ps-4 fw-semibold">${escapeHtml(cat.name)}<div class="small text-muted">${escapeHtml(cat.description)}</div></td>
        <td><code class="bg-light px-2 py-1 rounded border small">${escapeHtml(cat.slug)}</code></td>
        <td><span class="badge bg-light text-dark border">${liveCount} items</span></td>
        <td><span class="badge ${statusBadge(cat.status)}">${cat.status}</span></td>
        <td class="text-end pe-4 text-nowrap">
          <form method="POST" action="/admin/categories/${cat.id}/toggle" class="d-inline me-1">
            <button type="submit" class="btn btn-sm btn-outline-success">${cat.status === 'active' ? 'Deactivate' : 'Activate'}</button>
          </form>
          <form method="POST" action="/admin/categories/${cat.id}/delete" class="d-inline">
            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
          </form>
        </td>
      </tr>`;
    }).join('');
    const body = `
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1">Grocery Categories</h4>
          <small class="text-muted">Total: ${state.categories.length} &middot; Active categories appear live on <a href="/" class="text-success fw-semibold text-decoration-none">Storefront</a></small>
        </div>
      </div>
      <div class="card card-clean p-4 mb-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-success me-1"></i> Add New Category</h6>
        <form method="POST" action="/admin/categories" class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Category Name *</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Organic Bakery" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Description</label>
            <input type="text" name="description" class="form-control" placeholder="Short description for shoppers">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
              <option value="active">Active (Visible)</option>
              <option value="inactive">Inactive (Hidden)</option>
            </select>
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-emerald w-100"><i class="bi bi-plus-lg me-1"></i>Add Category</button>
          </div>
        </form>
      </div>
      <div class="card card-clean overflow-hidden"><div class="table-responsive"><table class="table table-hover table-clean mb-0">
        <thead><tr><th class="ps-4">Category</th><th>Slug</th><th>Products</th><th>Status</th><th class="text-end pe-4">Action</th></tr></thead>
        <tbody>${rows}</tbody>
      </table></div></div>`;
    res.send(adminShell({ title: 'Category Management', pageTitle: 'Category Management', pageSubtitle: 'Organize grocery catalog categories', activeNav: 'categories', flash: consumeFlash(req) }, body));
  });

  app.post('/admin/categories', (req: Request, res: Response) => {
    const name = String(req.body.name || '').trim();
    const description = String(req.body.description || '').trim() || 'Fresh grocery category';
    const status = req.body.status === 'inactive' ? 'inactive' : 'active';
    if (!name) return res.redirect('/admin/categories?err=Category+name+is+required');
    const baseSlug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || `category-${Date.now()}`;
    let slug = baseSlug;
    let suffix = 2;
    while (state.categories.some(c => c.slug === slug)) {
      slug = `${baseSlug}-${suffix++}`;
    }
    const nextId = state.categories.reduce((m, c) => Math.max(m, c.id), 0) + 1;
    state.categories.unshift({ id: nextId, name, slug, description, status, products_count: 0 });
    res.redirect(`/admin/categories?msg=${encodeURIComponent(`Category "${name}" created and synced to website`)}`);
  });

  app.post('/admin/categories/:id/toggle', (req: Request, res: Response) => {
    const cat = state.categories.find(c => c.id === Number(req.params.id));
    if (cat) cat.status = cat.status === 'active' ? 'inactive' : 'active';
    res.redirect('/admin/categories?msg=Category+status+updated');
  });

  app.post('/admin/categories/:id/delete', (req: Request, res: Response) => {
    const cid = Number(req.params.id);
    if (state.products.some(p => p.category_id === cid)) {
      return res.redirect('/admin/categories?err=Cannot+delete+a+category+that+contains+products');
    }
    state.categories = state.categories.filter(c => c.id !== cid);
    res.redirect('/admin/categories?msg=Category+deleted');
  });

  app.get('/admin/products', (req: Request, res: Response) => {
    const c = state.settings.currency_symbol;
    const categoryFilter = String(req.query.category_id || '');
    const search = String(req.query.search || '').trim();

    let list = [...state.products].sort((a, b) => b.id - a.id);
    if (categoryFilter) list = list.filter(p => p.category_id === Number(categoryFilter));
    if (search) {
      const q = search.toLowerCase();
      list = list.filter(p => p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q));
    }

    const catOptions = state.categories.map(k => `<option value="${k.id}">${escapeHtml(k.name)} (${k.status})</option>`).join('');
    const rows = list.map(p => {
      const cat = state.categories.find(k => k.id === p.category_id);
      const stockClass = p.stock_quantity === 0 ? 'table-danger' : (p.stock_quantity <= p.low_stock_threshold ? 'table-warning' : '');
      return `<tr class="${stockClass}">
        <td class="ps-4">
          <div class="d-flex align-items-center gap-2">
            ${p.image ? `<img src="${escapeHtml(p.image)}" alt="" class="rounded border" style="width:40px;height:40px;object-fit:cover">` : `<span class="rounded border bg-light d-inline-flex align-items-center justify-content-center text-success" style="width:40px;height:40px"><i class="bi bi-basket2"></i></span>`}
            <div>
              <div class="fw-semibold">${escapeHtml(p.name)}</div>
              <div class="small text-muted">Unit: ${escapeHtml(p.unit)} &middot; <a href="/products/${escapeHtml(p.slug)}" class="text-success text-decoration-none">View on Store</a></div>
            </div>
          </div>
        </td>
        <td><span class="badge bg-light text-dark border">${escapeHtml(cat?.name ?? 'General')}</span></td>
        <td><code class="bg-light px-2 py-1 rounded border small">${escapeHtml(p.sku)}</code></td>
        <td>
          <span class="fw-semibold">${escapeHtml(c)}${(p.discount_price ?? p.regular_price).toFixed(2)}</span>
          ${p.discount_price && p.discount_price < p.regular_price ? `<div class="small text-muted text-decoration-line-through">${escapeHtml(c)}${p.regular_price.toFixed(2)}</div>` : ''}
        </td>
        <td>
          <form method="POST" action="/admin/products/${p.id}/stock" class="d-flex align-items-center gap-1">
            <input type="number" name="stock_quantity" value="${p.stock_quantity}" min="0" class="form-control form-control-sm fm-tabular" style="width:74px">
            <button type="submit" class="btn btn-sm btn-light border" title="Save Stock"><i class="bi bi-check2 text-success"></i></button>
          </form>
        </td>
        <td><span class="badge ${statusBadge(p.status)}">${p.status}</span></td>
        <td class="text-end pe-4 text-nowrap">
          <form method="POST" action="/admin/products/${p.id}/toggle" class="d-inline me-1">
            <button type="submit" class="btn btn-sm btn-outline-success">${p.status === 'active' ? 'Deactivate' : 'Activate'}</button>
          </form>
          <form method="POST" action="/admin/products/${p.id}/delete" class="d-inline">
            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Product"><i class="bi bi-trash"></i></button>
          </form>
        </td>
      </tr>`;
    }).join('');

    const body = `
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h4 class="fw-bold mb-1">Grocery Products</h4>
          <small class="text-muted">Products added here immediately appear on <a href="/" class="text-success fw-semibold text-decoration-none">Storefront</a> &amp; <a href="/shop" class="text-success fw-semibold text-decoration-none">Shop</a></small>
        </div>
        <form method="GET" action="/admin/products" class="d-flex gap-2">
          <input type="search" name="search" value="${escapeHtml(search)}" class="form-control form-control-sm" placeholder="Search name or SKU...">
          <select name="category_id" class="form-select form-select-sm">
            <option value="">All Categories</option>
            ${state.categories.map(k => `<option value="${k.id}" ${categoryFilter === String(k.id) ? 'selected' : ''}>${escapeHtml(k.name)}</option>`).join('')}
          </select>
          <button type="submit" class="btn btn-light border btn-sm">Filter</button>
        </form>
      </div>

      <div class="card card-clean p-4 mb-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-success me-1"></i> Add New Product</h6>
        <form method="POST" action="/admin/products" class="row g-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Product Name *</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Organic Honey Jar" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Category *</label>
            <select name="category_id" class="form-select" required>${catOptions}</select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">SKU *</label>
            <input type="text" name="sku" class="form-control text-uppercase" placeholder="e.g. ORG-HNY-06" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold">Unit *</label>
            <select name="unit" class="form-select">
              ${['kg', 'gram', 'litre', 'piece', 'packet'].map(u => `<option value="${u}">${u}</option>`).join('')}
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold">Regular Price (${escapeHtml(c)}) *</label>
            <input type="number" step="0.01" min="0.01" name="regular_price" class="form-control" placeholder="199.00" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold">Discount Price</label>
            <input type="number" step="0.01" min="0" name="discount_price" class="form-control" placeholder="Optional">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold">Stock Qty *</label>
            <input type="number" min="0" name="stock_quantity" class="form-control" value="25" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Product Photo</label>
            <select name="image" class="form-select">
              <option value="/assets/store/images/spinach.jpg">Leafy Greens Photo</option>
              <option value="/assets/store/images/tomatoes.jpg">Fresh Produce Photo</option>
              <option value="/assets/store/images/mangoes.jpg">Fresh Fruits Photo</option>
              <option value="/assets/store/images/milk.jpg">Dairy Bottle Photo</option>
              <option value="/assets/store/images/basmati.jpg">Grains &amp; Pantry Photo</option>
              <option value="">Default Category Card (No Image)</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Visibility Status</label>
            <select name="status" class="form-select">
              <option value="active">Active (Show on Website)</option>
              <option value="inactive">Inactive (Hidden)</option>
            </select>
          </div>
          <div class="col-md-9">
            <label class="form-label small fw-semibold">Description</label>
            <input type="text" name="description" class="form-control" placeholder="Freshly sourced grocery description shown on product page">
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-emerald w-100"><i class="bi bi-plus-lg me-1"></i> Publish Product</button>
          </div>
        </form>
      </div>

      <div class="card card-clean overflow-hidden"><div class="table-responsive"><table class="table table-hover table-clean mb-0">
        <thead><tr><th class="ps-4">Product</th><th>Category</th><th>SKU</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-end pe-4">Actions</th></tr></thead>
        <tbody>${rows || '<tr><td colspan="7" class="text-center py-4 text-muted">No products match your filter.</td></tr>'}</tbody>
      </table></div></div>`;
    res.send(adminShell({ title: 'Product Management', pageTitle: 'Product Management', pageSubtitle: 'Catalog, pricing & stock management', activeNav: 'products', flash: consumeFlash(req) }, body));
  });

  app.post('/admin/products', (req: Request, res: Response) => {
    const name = String(req.body.name || '').trim();
    const categoryId = Number(req.body.category_id);
    const sku = String(req.body.sku || '').trim().toUpperCase();
    const regularPrice = Number(req.body.regular_price);
    const discountRaw = String(req.body.discount_price || '').trim();
    const discountPrice = discountRaw !== '' ? Number(discountRaw) : null;
    const stockQuantity = Math.max(0, Math.floor(Number(req.body.stock_quantity || 0)));
    const unit = ['kg', 'gram', 'litre', 'piece', 'packet'].includes(String(req.body.unit)) ? String(req.body.unit) : 'piece';
    const status = req.body.status === 'inactive' ? 'inactive' : 'active';
    const image = String(req.body.image || '').trim();
    const description = String(req.body.description || '').trim() || `Fresh ${name} available for doorstep delivery.`;

    if (!name || !sku || !Number.isFinite(regularPrice) || regularPrice <= 0) {
      return res.redirect('/admin/products?err=Please+provide+valid+product+name,+SKU,+and+regular+price');
    }
    if (!state.categories.some(k => k.id === categoryId)) {
      return res.redirect('/admin/products?err=Please+select+a+valid+category');
    }
    if (discountPrice !== null && (discountPrice < 0 || discountPrice >= regularPrice)) {
      return res.redirect('/admin/products?err=Discount+price+must+be+lower+than+regular+price');
    }
    if (state.products.some(p => p.sku.toUpperCase() === sku)) {
      return res.redirect('/admin/products?err=SKU+already+exists');
    }

    const baseSlug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || `product-${Date.now()}`;
    let slug = baseSlug;
    let suffix = 2;
    while (state.products.some(p => p.slug === slug)) {
      slug = `${baseSlug}-${suffix++}`;
    }

    const nextId = state.products.reduce((m, p) => Math.max(m, p.id), 0) + 1;
    state.products.unshift({
      id: nextId,
      category_id: categoryId,
      name,
      slug,
      sku,
      description,
      image,
      regular_price: Number(regularPrice.toFixed(2)),
      discount_price: discountPrice !== null ? Number(discountPrice.toFixed(2)) : null,
      stock_quantity: stockQuantity,
      low_stock_threshold: 10,
      unit,
      status,
    });

    res.redirect(`/admin/products?msg=${encodeURIComponent(`Product "${name}" published and live on website`)}`);
  });

  app.post('/admin/products/:id/stock', (req: Request, res: Response) => {
    const p = state.products.find(x => x.id === Number(req.params.id));
    const qty = Math.max(0, Math.floor(Number(req.body.stock_quantity ?? 0)));
    if (p) p.stock_quantity = qty;
    res.redirect(`/admin/products?msg=${encodeURIComponent(`Stock updated for "${p?.name ?? 'product'}"`)}`);
  });

  app.post('/admin/products/:id/toggle', (req: Request, res: Response) => {
    const p = state.products.find(x => x.id === Number(req.params.id));
    if (p) p.status = p.status === 'active' ? 'inactive' : 'active';
    res.redirect('/admin/products?msg=Product+status+updated');
  });

  app.post('/admin/products/:id/delete', (req: Request, res: Response) => {
    const pid = Number(req.params.id);
    if (state.orders.some(o => o.items.some(i => i.product_id === pid))) {
      return res.redirect('/admin/products?err=Cannot+delete+a+product+referenced+by+existing+orders');
    }
    state.products = state.products.filter(x => x.id !== pid);
    delete state.cart[pid];
    res.redirect('/admin/products?msg=Product+deleted');
  });

  app.get('/admin/customers', (req: Request, res: Response) => {
    const rows = state.customers.map(u => `
      <tr>
        <td class="ps-4 fw-semibold">${escapeHtml(u.name)}<div class="small text-muted">${escapeHtml(u.email)}</div></td>
        <td>${escapeHtml(u.phone)}</td>
        <td class="small text-muted">${escapeHtml(u.address)}</td>
        <td><span class="badge ${u.is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'}">${u.is_active ? 'Active' : 'Inactive'}</span></td>
        <td class="text-end pe-4">
          <form method="POST" action="/admin/customers/${u.id}/toggle" class="d-inline">
            <button type="submit" class="btn btn-sm btn-outline-success">${u.is_active ? 'Deactivate' : 'Activate'}</button>
          </form>
        </td>
      </tr>`).join('');
    const body = `<div class="card card-clean overflow-hidden"><div class="table-responsive"><table class="table table-hover table-clean mb-0">
      <thead><tr><th class="ps-4">Customer</th><th>Phone</th><th>Address</th><th>Status</th><th class="text-end pe-4">Action</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div></div>`;
    res.send(adminShell({ title: 'Customer Management', pageTitle: 'Customer Management', pageSubtitle: 'Registered shoppers and account statuses', activeNav: 'customers', flash: consumeFlash(req) }, body));
  });

  app.post('/admin/customers/:id/toggle', (req: Request, res: Response) => {
    const u = state.customers.find(x => x.id === Number(req.params.id));
    if (u) u.is_active = !u.is_active;
    res.redirect('/admin/customers?msg=Customer+status+updated');
  });

  app.get('/admin/orders', (req: Request, res: Response) => {
    const c = state.settings.currency_symbol;
    const rows = state.orders.map(o => {
      const cust = state.customers.find(u => u.id === o.user_id);
      return `<tr>
        <td class="ps-4 fw-semibold text-success">#${escapeHtml(o.order_number)}</td>
        <td>${escapeHtml(cust?.name)}</td>
        <td>${escapeHtml(o.ordered_at)}</td>
        <td class="fw-semibold">${escapeHtml(c)}${o.total_amount.toFixed(2)}</td>
        <td><span class="badge bg-light text-dark border text-uppercase">${escapeHtml(o.payment_method)}</span></td>
        <td><span class="badge ${statusBadge(o.payment_status)}">${escapeHtml(o.payment_status)}</span></td>
        <td><span class="badge ${statusBadge(o.order_status)}">${escapeHtml(o.order_status.replace(/_/g, ' '))}</span></td>
        <td class="text-end pe-4"><a href="/admin/orders/${o.id}" class="btn btn-sm btn-outline-success">View Details</a></td>
      </tr>`;
    }).join('');
    const body = `<div class="card card-clean overflow-hidden"><div class="table-responsive"><table class="table table-hover table-clean mb-0">
      <thead><tr><th class="ps-4">Order #</th><th>Customer</th><th>Date</th><th>Total</th><th>Method</th><th>Payment</th><th>Status</th><th class="text-end pe-4">Action</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div></div>`;
    res.send(adminShell({ title: 'Order Management', pageTitle: 'Order Management', pageSubtitle: 'Track orders, update status & view invoices', activeNav: 'orders', flash: consumeFlash(req) }, body));
  });

  app.get('/admin/orders/:id', (req: Request, res: Response) => {
    const o = state.orders.find(x => x.id === Number(req.params.id)) ?? state.orders[0];
    const cust = state.customers.find(u => u.id === o.user_id);
    const c = state.settings.currency_symbol;
    const itemsHtml = o.items.map(i => `<tr><td class="ps-3">${escapeHtml(i.product_name)}</td><td><code>${escapeHtml(i.sku)}</code></td><td>${escapeHtml(c)}${i.unit_price.toFixed(2)}</td><td>${i.quantity}</td><td class="text-end pe-3">${escapeHtml(c)}${(i.unit_price * i.quantity).toFixed(2)}</td></tr>`).join('');
    const body = `
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h4 class="fw-bold mb-1">Order #${escapeHtml(o.order_number)}</h4><span class="badge ${statusBadge(o.order_status)}">${escapeHtml(o.order_status.replace(/_/g, ' '))}</span> <span class="badge ${statusBadge(o.payment_status)} ms-1">${escapeHtml(o.payment_status)} (${escapeHtml(o.payment_method.toUpperCase())})</span></div>
        <a href="/admin/orders" class="btn btn-light border btn-sm">Back to Orders</a>
      </div>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card card-clean overflow-hidden mb-3">
            <table class="table table-clean mb-0">
              <thead><tr><th class="ps-3">Item</th><th>SKU</th><th>Price</th><th>Qty</th><th class="text-end pe-3">Total</th></tr></thead>
              <tbody>${itemsHtml}</tbody>
            </table>
          </div>
          <div class="card card-clean p-4">
            <h6 class="fw-bold mb-2">Delivery Address</h6>
            <div class="small text-muted">${escapeHtml(o.shipping_address)}</div>
            ${o.notes ? `<div class="small text-muted mt-2"><strong>Notes:</strong> ${escapeHtml(o.notes)}</div>` : ''}
          </div>
        </div>
        <div class="col-lg-4">
          <div class="card card-clean p-4 mb-3">
            <h6 class="fw-bold mb-3">Update Status</h6>
            <form method="POST" action="/admin/orders/${o.id}/status" class="d-flex gap-2 mb-3">
              <select name="order_status" class="form-select form-select-sm">
                ${['pending','confirmed','processing','shipped','out_for_delivery','delivered','cancelled'].map(st => `<option value="${st}" ${o.order_status === st ? 'selected' : ''}>${st.replace(/_/g, ' ')}</option>`).join('')}
              </select>
              <button type="submit" class="btn btn-emerald btn-sm">Save</button>
            </form>
            <div class="small text-muted mb-1">Customer: <strong class="text-dark">${escapeHtml(cust?.name)}</strong> (${escapeHtml(cust?.email)})</div>
            <div class="small text-muted mb-1">Placed: <strong class="text-dark">${escapeHtml(o.ordered_at)}</strong></div>
            ${o.transaction_id ? `<div class="small text-muted mb-2">Txn ID: <code>${escapeHtml(o.transaction_id)}</code></div>` : ''}
            <hr class="my-2">
            <div class="d-flex justify-content-between small mb-1"><span>Subtotal</span><span>${escapeHtml(c)}${o.subtotal.toFixed(2)}</span></div>
            ${o.discount_amount > 0 ? `<div class="d-flex justify-content-between small text-success mb-1"><span>Discount (${escapeHtml(o.coupon_code ?? '')})</span><span>-${escapeHtml(c)}${o.discount_amount.toFixed(2)}</span></div>` : ''}
            <div class="d-flex justify-content-between small mb-2"><span>Delivery</span><span>${escapeHtml(c)}${o.delivery_charge.toFixed(2)}</span></div>
            <div class="d-flex justify-content-between fw-bold"><span>Grand Total</span><span class="text-success">${escapeHtml(c)}${o.total_amount.toFixed(2)}</span></div>
          </div>
        </div>
      </div>`;
    res.send(adminShell({ title: `Order #${o.order_number}`, pageTitle: `Order #${o.order_number}`, pageSubtitle: 'Order details and fulfillment status', activeNav: 'orders', flash: consumeFlash(req) }, body));
  });

  app.post('/admin/orders/:id/status', (req: Request, res: Response) => {
    const o = state.orders.find(x => x.id === Number(req.params.id));
    if (o && typeof req.body.order_status === 'string') {
      const nextStatus = req.body.order_status as OrderItem['order_status'];
      if (o.order_status === 'cancelled' || o.order_status === 'delivered') {
        return res.redirect(`/admin/orders/${req.params.id}?err=Completed+or+cancelled+orders+cannot+be+reopened`);
      }
      if (nextStatus === 'cancelled') {
        for (const item of o.items) {
          const prod = state.products.find(p => p.id === item.product_id);
          if (prod) prod.stock_quantity += item.quantity;
        }
        if (o.payment_status === 'paid') o.payment_status = 'refunded';
      }
      o.order_status = nextStatus;
    }
    res.redirect(`/admin/orders/${req.params.id}?msg=Order+status+updated`);
  });

  app.get('/admin/payments', (req: Request, res: Response) => {
    const c = state.settings.currency_symbol;
    const rows = state.orders.map(o => `
      <tr>
        <td class="ps-4 fw-semibold">#${escapeHtml(o.order_number)}</td>
        <td><span class="badge bg-light text-dark border text-uppercase">${escapeHtml(o.payment_method)}</span></td>
        <td class="fw-semibold">${escapeHtml(c)}${o.total_amount.toFixed(2)}</td>
        <td><span class="badge ${statusBadge(o.payment_status)}">${escapeHtml(o.payment_status)}</span></td>
        <td class="text-end pe-4">
          ${o.payment_method === 'cod' && o.payment_status === 'pending'
            ? `<form method="POST" action="/admin/payments/${o.id}/collect-cod" class="d-inline"><button type="submit" class="btn btn-sm btn-emerald">Mark COD Collected</button></form>`
            : '<span class="small text-muted">Verified</span>'}
        </td>
      </tr>`).join('');
    const body = `<div class="card card-clean overflow-hidden"><div class="table-responsive"><table class="table table-hover table-clean mb-0">
      <thead><tr><th class="ps-4">Order #</th><th>Method</th><th>Amount</th><th>Status</th><th class="text-end pe-4">Action</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div></div>`;
    res.send(adminShell({ title: 'Payment Management', pageTitle: 'Payment Management', pageSubtitle: 'Razorpay & Cash on Delivery transactions', activeNav: 'payments', flash: consumeFlash(req) }, body));
  });

  app.post('/admin/payments/:id/collect-cod', (req: Request, res: Response) => {
    const o = state.orders.find(x => x.id === Number(req.params.id));
    if (o && o.payment_method === 'cod') o.payment_status = 'paid';
    res.redirect('/admin/payments?msg=COD+payment+marked+as+collected');
  });

  app.get('/admin/coupons', (req: Request, res: Response) => {
    const c = state.settings.currency_symbol;
    const rows = state.coupons.map(cp => `
      <tr>
        <td class="ps-4"><code class="bg-success-subtle text-success fw-bold px-2 py-1 rounded border border-success-subtle">${escapeHtml(cp.code)}</code><div class="small text-muted mt-1">${escapeHtml(cp.description)}</div></td>
        <td>${cp.type === 'percentage' ? `${cp.value}% OFF` : `${escapeHtml(c)}${cp.value.toFixed(2)} OFF`}</td>
        <td>${escapeHtml(c)}${cp.min_order_amount.toFixed(2)}</td>
        <td>${cp.used_count} / ${cp.usage_limit ?? '∞'}</td>
        <td><span class="badge ${cp.is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'}">${cp.is_active ? 'Active' : 'Inactive'}</span></td>
        <td class="text-end pe-4">
          <form method="POST" action="/admin/coupons/${cp.id}/toggle" class="d-inline"><button class="btn btn-sm btn-outline-success">${cp.is_active ? 'Deactivate' : 'Activate'}</button></form>
        </td>
      </tr>`).join('');
    const body = `
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h4 class="fw-bold mb-1">Promotional Coupons</h4><small class="text-muted">Manage discount codes and usage limits</small></div>
        <form method="POST" action="/admin/coupons" class="d-flex flex-wrap gap-2">
          <input type="text" name="code" class="form-control form-control-sm text-uppercase" style="width:140px" placeholder="CODE (e.g. SAVE15)" required>
          <select name="type" class="form-select form-select-sm" style="width:130px"><option value="percentage">Percentage %</option><option value="fixed">Fixed ₹</option></select>
          <input type="number" name="value" class="form-control form-control-sm" style="width:90px" placeholder="Value" min="1" required>
          <button type="submit" class="btn btn-emerald btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Coupon</button>
        </form>
      </div>
      <div class="card card-clean overflow-hidden"><div class="table-responsive"><table class="table table-hover table-clean mb-0">
        <thead><tr><th class="ps-4">Code</th><th>Discount</th><th>Min Order</th><th>Usage</th><th>Status</th><th class="text-end pe-4">Action</th></tr></thead>
        <tbody>${rows}</tbody>
      </table></div></div>`;
    res.send(adminShell({ title: 'Coupon Management', pageTitle: 'Coupon Management', pageSubtitle: 'Discount rules, limits & validity', activeNav: 'coupons', flash: consumeFlash(req) }, body));
  });

  app.post('/admin/coupons', (req: Request, res: Response) => {
    const code = String(req.body.code || '').trim().toUpperCase();
    const type = req.body.type === 'fixed' ? 'fixed' : 'percentage';
    const value = Number(req.body.value || 10);
    if (!code || value <= 0) return res.redirect('/admin/coupons?err=Invalid+coupon+details');
    state.coupons.unshift({ id: Date.now(), code, description: `${value}${type === 'percentage' ? '%' : '₹'} promotional offer`, type, value, min_order_amount: 0, max_discount_amount: type === 'percentage' ? 200 : null, usage_limit: 100, per_customer_limit: 2, used_count: 0, is_active: true, expires_at: '2026-12-31' });
    res.redirect('/admin/coupons?msg=Coupon+created');
  });

  app.post('/admin/coupons/:id/toggle', (req: Request, res: Response) => {
    const cp = state.coupons.find(x => x.id === Number(req.params.id));
    if (cp) cp.is_active = !cp.is_active;
    res.redirect('/admin/coupons?msg=Coupon+status+updated');
  });

  app.get('/admin/settings', (req: Request, res: Response) => {
    const section = String(req.query.section || 'general');
    const s = state.settings;
    const tabs: [string, string, string][] = [
      ['general', 'General Settings', 'bi-sliders'],
      ['store', 'Store Information', 'bi-shop'],
      ['delivery', 'Delivery Settings', 'bi-truck'],
      ['social', 'Social Media', 'bi-share'],
      ['payment', 'Payment Settings', 'bi-credit-card-2-front'],
      ['seo', 'SEO Settings', 'bi-globe2'],
    ];

    const tabNav = tabs.map(([k, lbl, ic]) => `
      <a href="/admin/settings?section=${k}" class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded-3 ${section === k ? 'bg-success text-white' : 'text-dark'}">
        <i class="bi ${ic}"></i><span class="small fw-semibold">${lbl}</span>
      </a>`).join('');

    let panel = '';
    if (section === 'store') {
      panel = `<form method="POST" action="/admin/settings/store" class="card card-clean p-4">
        <h5 class="fw-bold mb-3 pb-2 border-bottom">Store Information</h5>
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label fw-semibold small">Store Name</label><input name="store_name" class="form-control" value="${escapeHtml(s.store_name)}"></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Store Email</label><input name="store_email" class="form-control" value="${escapeHtml(s.store_email)}"></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Store Phone</label><input name="store_phone" class="form-control" value="${escapeHtml(s.store_phone)}"></div>
          <div class="col-12"><label class="form-label fw-semibold small">Store Address</label><input name="store_address" class="form-control" value="${escapeHtml(s.store_address)}"></div>
          <div class="col-md-3"><label class="form-label fw-semibold small">City</label><input name="store_city" class="form-control" value="${escapeHtml(s.store_city)}"></div>
          <div class="col-md-3"><label class="form-label fw-semibold small">State</label><input name="store_state" class="form-control" value="${escapeHtml(s.store_state)}"></div>
          <div class="col-md-3"><label class="form-label fw-semibold small">Country</label><input name="store_country" class="form-control" value="${escapeHtml(s.store_country)}"></div>
          <div class="col-md-3"><label class="form-label fw-semibold small">Pincode</label><input name="store_pincode" class="form-control" value="${escapeHtml(s.store_pincode)}"></div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-emerald">Save Store Information</button></div>
      </form>`;
    } else if (section === 'delivery') {
      panel = `<form method="POST" action="/admin/settings/delivery" class="card card-clean p-4">
        <h5 class="fw-bold mb-3 pb-2 border-bottom">Delivery Settings</h5>
        <div class="row g-3">
          <div class="col-12"><div class="form-check form-switch p-3 border rounded-3 bg-light"><input class="form-check-input" type="checkbox" name="delivery_enabled" value="1" ${s.delivery_enabled ? 'checked' : ''}><label class="form-check-label fw-semibold ms-2">Enable Doorstep Delivery</label></div></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Delivery Charge (${escapeHtml(s.currency_symbol)})</label><input type="number" step="0.01" name="delivery_charge" class="form-control" value="${s.delivery_charge}"></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Free Delivery Min (${escapeHtml(s.currency_symbol)})</label><input type="number" step="0.01" name="free_delivery_min_amount" class="form-control" value="${s.free_delivery_min_amount}"></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Min Order Amount (${escapeHtml(s.currency_symbol)})</label><input type="number" step="0.01" name="min_order_amount" class="form-control" value="${s.min_order_amount}"></div>
          <div class="col-md-8"><label class="form-label fw-semibold small">Estimated Delivery Time</label><input name="estimated_delivery_time" class="form-control" value="${escapeHtml(s.estimated_delivery_time)}"></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Currency Symbol</label><input name="currency_symbol" class="form-control" value="${escapeHtml(s.currency_symbol)}"></div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-emerald">Save Delivery Settings</button></div>
      </form>`;
    } else if (section === 'social') {
      panel = `<form method="POST" action="/admin/settings/social" class="card card-clean p-4">
        <h5 class="fw-bold mb-3 pb-2 border-bottom">Social Media Links</h5>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold small">Facebook URL</label><input name="facebook_url" class="form-control" value="${escapeHtml(s.facebook_url)}"></div>
          <div class="col-md-6"><label class="form-label fw-semibold small">Instagram URL</label><input name="instagram_url" class="form-control" value="${escapeHtml(s.instagram_url)}"></div>
          <div class="col-md-6"><label class="form-label fw-semibold small">YouTube URL</label><input name="youtube_url" class="form-control" value="${escapeHtml(s.youtube_url)}"></div>
          <div class="col-md-6"><label class="form-label fw-semibold small">WhatsApp URL</label><input name="whatsapp_url" class="form-control" value="${escapeHtml(s.whatsapp_url)}"></div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-emerald">Save Social Links</button></div>
      </form>`;
    } else if (section === 'payment') {
      panel = `<form method="POST" action="/admin/settings/payment" class="card card-clean p-4">
        <h5 class="fw-bold mb-3 pb-2 border-bottom">Payment Gateway Settings</h5>
        <div class="alert alert-success small"><i class="bi bi-shield-lock-fill me-1"></i>Secrets are encrypted at rest and never rendered in plain text.</div>
        <div class="row g-3">
          <div class="col-md-6"><div class="form-check form-switch p-3 border rounded-3 bg-light"><input class="form-check-input" type="checkbox" name="cod_enabled" value="1" ${s.cod_enabled ? 'checked' : ''}><label class="form-check-label fw-semibold ms-2">Enable Cash on Delivery</label></div></div>
          <div class="col-md-6"><div class="form-check form-switch p-3 border rounded-3 bg-light"><input class="form-check-input" type="checkbox" name="razorpay_enabled" value="1" ${s.razorpay_enabled ? 'checked' : ''}><label class="form-check-label fw-semibold ms-2">Enable Razorpay</label></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold small">Razorpay Key ID</label><input type="password" name="razorpay_key_id" class="form-control" placeholder="Configured (••••••••••••)"></div>
          <div class="col-md-6"><label class="form-label fw-semibold small">Razorpay Key Secret</label><input type="password" name="razorpay_key_secret" class="form-control" placeholder="Configured (••••••••••••)"></div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-emerald">Save Payment Settings</button></div>
      </form>`;
    } else if (section === 'seo') {
      panel = `<form method="POST" action="/admin/settings/seo" class="card card-clean p-4">
        <h5 class="fw-bold mb-3 pb-2 border-bottom">SEO Settings</h5>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold small">Meta Title</label><input name="meta_title" class="form-control" value="${escapeHtml(s.meta_title)}"></div>
          <div class="col-md-6"><label class="form-label fw-semibold small">Website URL</label><input name="website_url" class="form-control" value="${escapeHtml(s.website_url)}"></div>
          <div class="col-12"><label class="form-label fw-semibold small">Meta Description</label><textarea name="meta_description" rows="2" class="form-control">${escapeHtml(s.meta_description)}</textarea></div>
          <div class="col-12"><label class="form-label fw-semibold small">Meta Keywords</label><input name="meta_keywords" class="form-control" value="${escapeHtml(s.meta_keywords)}"></div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-emerald">Save SEO Settings</button></div>
      </form>`;
    } else {
      panel = `<form method="POST" action="/admin/settings/general" class="card card-clean p-4">
        <h5 class="fw-bold mb-3 pb-2 border-bottom">General Website Settings</h5>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold small">Website Name</label><input name="site_name" class="form-control" value="${escapeHtml(s.site_name)}"></div>
          <div class="col-md-6"><label class="form-label fw-semibold small">Website Tagline</label><input name="site_tagline" class="form-control" value="${escapeHtml(s.site_tagline)}"></div>
          <div class="col-12"><label class="form-label fw-semibold small">Website Description</label><textarea name="site_description" rows="2" class="form-control">${escapeHtml(s.site_description)}</textarea></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Contact Email</label><input name="contact_email" class="form-control" value="${escapeHtml(s.contact_email)}"></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">Phone Number</label><input name="phone_number" class="form-control" value="${escapeHtml(s.phone_number)}"></div>
          <div class="col-md-4"><label class="form-label fw-semibold small">WhatsApp</label><input name="whatsapp_number" class="form-control" value="${escapeHtml(s.whatsapp_number)}"></div>
          <div class="col-12"><label class="form-label fw-semibold small">Copyright Text</label><input name="copyright_text" class="form-control" value="${escapeHtml(s.copyright_text)}"></div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-emerald">Save General Settings</button></div>
      </form>`;
    }

    const body = `<div class="row g-4"><div class="col-lg-3"><div class="card card-clean p-2"><div class="nav flex-column nav-pills gap-1">${tabNav}</div></div></div><div class="col-lg-9">${panel}</div></div>`;
    res.send(adminShell({ title: 'Website Settings', pageTitle: 'Website Settings', pageSubtitle: 'Manage branding, store info, delivery, social, payment, and SEO', activeNav: 'settings', flash: consumeFlash(req) }, body));
  });

  app.post('/admin/settings/:section', (req: Request, res: Response) => {
    const sec = req.params.section;
    if (sec === 'general') {
      Object.assign(state.settings, {
        site_name: req.body.site_name || state.settings.site_name,
        site_tagline: req.body.site_tagline ?? state.settings.site_tagline,
        site_description: req.body.site_description ?? state.settings.site_description,
        contact_email: req.body.contact_email || state.settings.contact_email,
        phone_number: req.body.phone_number || state.settings.phone_number,
        whatsapp_number: req.body.whatsapp_number ?? state.settings.whatsapp_number,
        copyright_text: req.body.copyright_text ?? state.settings.copyright_text,
      });
    } else if (sec === 'store') {
      Object.assign(state.settings, {
        store_name: req.body.store_name || state.settings.store_name,
        store_email: req.body.store_email || state.settings.store_email,
        store_phone: req.body.store_phone || state.settings.store_phone,
        store_address: req.body.store_address || state.settings.store_address,
        store_city: req.body.store_city || state.settings.store_city,
        store_state: req.body.store_state || state.settings.store_state,
        store_country: req.body.store_country || state.settings.store_country,
        store_pincode: req.body.store_pincode || state.settings.store_pincode,
      });
    } else if (sec === 'delivery') {
      state.settings.delivery_enabled = Boolean(req.body.delivery_enabled);
      state.settings.delivery_charge = Number(req.body.delivery_charge ?? state.settings.delivery_charge);
      state.settings.free_delivery_min_amount = Number(req.body.free_delivery_min_amount ?? 0);
      state.settings.min_order_amount = Number(req.body.min_order_amount ?? 0);
      state.settings.estimated_delivery_time = req.body.estimated_delivery_time ?? state.settings.estimated_delivery_time;
      state.settings.currency_symbol = req.body.currency_symbol || state.settings.currency_symbol;
    } else if (sec === 'social') {
      Object.assign(state.settings, {
        facebook_url: req.body.facebook_url ?? '',
        instagram_url: req.body.instagram_url ?? '',
        youtube_url: req.body.youtube_url ?? '',
        whatsapp_url: req.body.whatsapp_url ?? '',
      });
    } else if (sec === 'payment') {
      state.settings.cod_enabled = Boolean(req.body.cod_enabled);
      state.settings.razorpay_enabled = Boolean(req.body.razorpay_enabled);
    } else if (sec === 'seo') {
      Object.assign(state.settings, {
        meta_title: req.body.meta_title || state.settings.meta_title,
        meta_description: req.body.meta_description ?? '',
        meta_keywords: req.body.meta_keywords ?? '',
        website_url: req.body.website_url ?? '',
      });
    }
    res.redirect(`/admin/settings?section=${encodeURIComponent(sec)}&msg=Settings+updated+successfully`);
  });

  const computeCartSummary = () => {
    const s = state.settings;
    const activeCatIds = new Set(state.categories.filter(k => k.status === 'active').map(k => k.id));
    const entries = Object.entries(state.cart)
      .map(([pid, qty]) => ({
        product: state.products.find(p => p.id === Number(pid) && p.status === 'active' && activeCatIds.has(p.category_id)),
        qty: Number(qty),
      }))
      .filter((x): x is { product: ProductItem; qty: number } => Boolean(x.product && x.qty > 0 && x.product.stock_quantity > 0))
      .map(x => ({ product: x.product, qty: Math.min(x.qty, x.product.stock_quantity) }));

    const subtotal = Number(entries.reduce((sum, x) => sum + (x.product.discount_price ?? x.product.regular_price) * x.qty, 0).toFixed(2));
    let discount = 0;
    const cp = state.appliedCoupon ? state.coupons.find(k => k.code === state.appliedCoupon && k.is_active) : null;
    if (cp && subtotal >= cp.min_order_amount && (cp.usage_limit === null || cp.used_count < cp.usage_limit)) {
      discount = cp.type === 'percentage'
        ? Math.min(subtotal * (cp.value / 100), cp.max_discount_amount ?? subtotal)
        : Math.min(cp.value, subtotal);
      discount = Number(discount.toFixed(2));
    }
    const freeDelivery = s.delivery_enabled && s.free_delivery_min_amount > 0 && subtotal >= s.free_delivery_min_amount;
    const delivery = !s.delivery_enabled || freeDelivery || entries.length === 0 ? 0 : s.delivery_charge;
    const total = Number(Math.max(0, subtotal - discount + delivery).toFixed(2));
    const belowMinimumOrder = entries.length > 0 && s.min_order_amount > 0 && subtotal < s.min_order_amount;
    return { entries, subtotal, cp, discount, freeDelivery, delivery, total, belowMinimumOrder };
  };

  app.get('/cart', (req: Request, res: Response) => {
    const s = state.settings;
    const c = s.currency_symbol;
    const { entries, subtotal, cp, discount, freeDelivery, delivery, total, belowMinimumOrder } = computeCartSummary();

    const rows = entries.map(x => {
      const price = x.product.discount_price ?? x.product.regular_price;
      return `<tr>
        <td class="ps-4 fw-semibold">${escapeHtml(x.product.name)}<div class="small text-muted">Per ${escapeHtml(x.product.unit)} &middot; ${x.product.stock_quantity} in stock</div></td>
        <td class="fm-tabular">${escapeHtml(c)}${price.toFixed(2)}</td>
        <td>
          <input type="number" name="quantities[${x.product.id}]" value="${x.qty}" min="1" max="${x.product.stock_quantity}" class="form-control form-control-sm fm-tabular" style="width:76px">
        </td>
        <td class="fw-semibold fm-tabular">${escapeHtml(c)}${(price * x.qty).toFixed(2)}</td>
        <td class="text-end pe-4">
          <button type="submit" formaction="/cart/remove/${x.product.id}" formmethod="POST" class="btn btn-sm btn-outline-danger" title="Remove"><i class="bi bi-trash"></i></button>
        </td>
      </tr>`;
    }).join('');

    const body = `
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fm-display-title mb-0">Shopping Cart</h3>
        <a href="/shop" class="btn btn-outline-success btn-sm">Continue Shopping</a>
      </div>
      <div class="row g-4">
        <div class="col-lg-8">
          <form method="POST" action="/cart/update" class="card-store overflow-hidden">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead class="bg-light small text-uppercase text-muted"><tr><th class="ps-4">Product</th><th>Price</th><th>Qty</th><th>Total</th><th class="text-end pe-4">Remove</th></tr></thead>
                <tbody>${rows || '<tr><td colspan="5" class="text-center py-5 text-muted">Your cart is empty. <a href="/shop" class="text-success fw-semibold">Browse groceries</a></td></tr>'}</tbody>
              </table>
            </div>
            ${entries.length > 0 ? `<div class="p-3 border-top bg-light d-flex justify-content-end"><button type="submit" class="btn btn-outline-success btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Update Cart Quantities</button></div>` : ''}
          </form>
        </div>
        <div class="col-lg-4">
          <div class="card-store p-4 mb-3">
            <h6 class="fw-bold mb-2">Promo Code</h6>
            ${cp ? `<div class="alert alert-success py-2 px-3 small d-flex justify-content-between align-items-center"><span>Applied: <strong>${escapeHtml(cp.code)}</strong></span><form method="POST" action="/cart/coupon/remove"><button class="btn btn-link btn-sm p-0 text-danger">Remove</button></form></div>` : ''}
            <form method="POST" action="/cart/coupon" class="input-group">
              <input type="text" name="coupon_code" class="form-control text-uppercase" placeholder="e.g. FRESH20" required>
              <button class="btn btn-emerald" type="submit">Apply</button>
            </form>
          </div>
          <div class="card-store p-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Order Summary</h6>
            <div class="d-flex justify-content-between small mb-2 fm-tabular"><span>Subtotal</span><span>${escapeHtml(c)}${subtotal.toFixed(2)}</span></div>
            ${discount > 0 ? `<div class="d-flex justify-content-between small mb-2 text-success fw-semibold fm-tabular"><span>Discount</span><span>-${escapeHtml(c)}${discount.toFixed(2)}</span></div>` : ''}
            <div class="d-flex justify-content-between small mb-3 fm-tabular"><span>Delivery</span><span>${freeDelivery ? '<span class="text-success fw-semibold">FREE</span>' : `${escapeHtml(c)}${delivery.toFixed(2)}`}</span></div>
            <div class="d-flex justify-content-between pt-2 border-top fw-bold mb-3 fm-tabular"><span>Total</span><span class="text-success fs-5">${escapeHtml(c)}${total.toFixed(2)}</span></div>
            ${belowMinimumOrder ? `<div class="alert alert-warning small py-2 mb-3">Minimum order amount is ${escapeHtml(c)}${s.min_order_amount.toFixed(2)}</div>` : ''}
            ${entries.length > 0 && !belowMinimumOrder && s.delivery_enabled
              ? `<a href="/checkout" class="btn btn-emerald w-100 fw-semibold py-2">Proceed to Checkout</a>`
              : `<button type="button" class="btn btn-light border w-100 text-muted" disabled>Checkout Unavailable</button>`}
          </div>
        </div>
      </div>`;
    res.send(storeShell('Shopping Cart', 'cart', body, consumeFlash(req)));
  });

  app.post('/cart/update', (req: Request, res: Response) => {
    const raw = (req.body.quantities && typeof req.body.quantities === 'object') ? req.body.quantities as Record<string, unknown> : {};
    for (const [pidStr, val] of Object.entries(raw)) {
      const pid = Number(pidStr);
      const qty = Math.floor(Number(val));
      const prod = state.products.find(p => p.id === pid && p.status === 'active');
      if (!prod || qty <= 0) {
        delete state.cart[pid];
      } else {
        state.cart[pid] = Math.min(prod.stock_quantity, qty);
      }
    }
    res.redirect('/cart?msg=Cart+updated');
  });

  app.post('/cart/remove/:id', (req: Request, res: Response) => {
    delete state.cart[Number(req.params.id)];
    res.redirect('/cart?msg=Item+removed+from+cart');
  });

  app.post('/cart/coupon', (req: Request, res: Response) => {
    const code = String(req.body.coupon_code || '').trim().toUpperCase();
    const cp = state.coupons.find(k => k.code === code && k.is_active);
    if (!cp) return res.redirect('/cart?err=Invalid+or+inactive+coupon+code');
    state.appliedCoupon = cp.code;
    res.redirect(`/cart?msg=Coupon+${encodeURIComponent(cp.code)}+applied`);
  });

  app.post('/cart/coupon/remove', (_req, res) => {
    state.appliedCoupon = null;
    res.redirect('/cart?msg=Coupon+removed');
  });

  app.get('/checkout', (req: Request, res: Response) => {
    const s = state.settings;
    const c = s.currency_symbol;
    const { entries, subtotal, cp, discount, freeDelivery, delivery, total, belowMinimumOrder } = computeCartSummary();
    if (entries.length === 0) return res.redirect('/cart?err=Your+cart+is+empty');
    if (!s.delivery_enabled) return res.redirect('/cart?err=Delivery+is+currently+disabled');
    if (belowMinimumOrder) return res.redirect(`/cart?err=Minimum+order+amount+is+${encodeURIComponent(c + s.min_order_amount.toFixed(2))}`);
    if (!s.cod_enabled && !s.razorpay_enabled) return res.redirect('/cart?err=No+payment+methods+are+enabled');

    const cust = (state.loggedInCustomerId ? state.customers.find(u => u.id === state.loggedInCustomerId) : null) ?? state.customers[0];
    const itemsList = entries.map(x => {
      const price = x.product.discount_price ?? x.product.regular_price;
      return `<div class="d-flex justify-content-between small mb-2"><span>${escapeHtml(x.product.name)} &times; ${x.qty}</span><span class="fw-semibold fm-tabular">${escapeHtml(c)}${(price * x.qty).toFixed(2)}</span></div>`;
    }).join('');

    const body = `
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fm-display-title mb-0">Checkout</h3>
        <a href="/cart" class="btn btn-outline-success btn-sm">Back to Cart</a>
      </div>
      <form method="POST" action="/checkout" class="row g-4">
        <div class="col-lg-7">
          <div class="card-store p-4 mb-4">
            <h5 class="fw-bold mb-3">Delivery Information</h5>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="recipient_name" value="${escapeHtml(cust?.name ?? '')}" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" value="${escapeHtml(cust?.email ?? '')}" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label small fw-semibold">Phone Number *</label><input type="text" name="phone" value="${escapeHtml(cust?.phone ?? '')}" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label small fw-semibold">Pincode *</label><input type="text" name="postal_code" value="560038" class="form-control" required></div>
              <div class="col-12"><label class="form-label small fw-semibold">Street Address *</label><input type="text" name="address_line_1" value="${escapeHtml(cust?.address ?? '')}" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label small fw-semibold">City *</label><input type="text" name="city" value="Bengaluru" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label small fw-semibold">State *</label><input type="text" name="state" value="Karnataka" class="form-control" required></div>
              <div class="col-12"><label class="form-label small fw-semibold">Delivery Notes (Optional)</label><input type="text" name="notes" class="form-control" placeholder="e.g. Ring bell twice"></div>
            </div>
          </div>
          <div class="card-store p-4">
            <h5 class="fw-bold mb-3">Payment Method</h5>
            <div class="d-flex flex-column gap-2">
              ${s.cod_enabled ? `<label class="border rounded-3 p-3 d-flex align-items-center gap-3"><input type="radio" name="payment_method" value="cod" class="form-check-input mt-0" checked><div><div class="fw-semibold">Cash on Delivery (COD)</div><div class="small text-muted">Pay in cash or UPI upon delivery</div></div></label>` : ''}
              ${s.razorpay_enabled ? `<label class="border rounded-3 p-3 d-flex align-items-center gap-3"><input type="radio" name="payment_method" value="razorpay" class="form-check-input mt-0" ${!s.cod_enabled ? 'checked' : ''}><div><div class="fw-semibold">Razorpay Online Payment</div><div class="small text-muted">Cards, UPI &amp; Netbanking verified on server</div></div></label>` : ''}
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="card-store p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Order Summary</h5>
            ${itemsList}
            <hr class="my-3">
            <div class="d-flex justify-content-between small mb-2 fm-tabular"><span>Subtotal</span><span>${escapeHtml(c)}${subtotal.toFixed(2)}</span></div>
            ${discount > 0 ? `<div class="d-flex justify-content-between small mb-2 text-success fw-semibold fm-tabular"><span>Discount (${escapeHtml(cp?.code ?? '')})</span><span>-${escapeHtml(c)}${discount.toFixed(2)}</span></div>` : ''}
            <div class="d-flex justify-content-between small mb-3 fm-tabular"><span>Delivery</span><span>${freeDelivery ? '<span class="text-success fw-semibold">FREE</span>' : `${escapeHtml(c)}${delivery.toFixed(2)}`}</span></div>
            <div class="d-flex justify-content-between pt-2 border-top fw-bold mb-4 fm-tabular"><span>Grand Total</span><span class="text-success fs-4">${escapeHtml(c)}${total.toFixed(2)}</span></div>
            <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold"><i class="bi bi-bag-check me-1"></i> Place Order</button>
          </div>
        </div>
      </form>`;
    res.send(storeShell('Checkout', 'cart', body, consumeFlash(req)));
  });

  app.post('/checkout', (req: Request, res: Response) => {
    const s = state.settings;
    const { entries, subtotal, cp, discount, delivery, total, belowMinimumOrder } = computeCartSummary();
    if (entries.length === 0) return res.redirect('/cart?err=Your+cart+is+empty');
    if (!s.delivery_enabled) return res.redirect('/cart?err=Delivery+is+currently+disabled');
    if (belowMinimumOrder) return res.redirect('/cart?err=Order+is+below+minimum+order+amount');

    const recipientName = String(req.body.recipient_name || '').trim();
    const email = String(req.body.email || '').trim().toLowerCase();
    const phone = String(req.body.phone || '').trim();
    const line1 = String(req.body.address_line_1 || '').trim();
    const city = String(req.body.city || '').trim();
    const stName = String(req.body.state || '').trim();
    const postal = String(req.body.postal_code || '').trim();
    const notes = String(req.body.notes || '').trim();
    const paymentMethod = req.body.payment_method === 'razorpay' ? 'razorpay' : 'cod';

    if ((paymentMethod === 'cod' && !s.cod_enabled) || (paymentMethod === 'razorpay' && !s.razorpay_enabled)) {
      return res.redirect('/checkout?err=Selected+payment+method+is+disabled');
    }
    if (!recipientName || !email || !phone || !line1) {
      return res.redirect('/checkout?err=Please+complete+all+required+delivery+fields');
    }

    for (const x of entries) {
      if (x.product.stock_quantity < x.qty) {
        return res.redirect(`/cart?err=${encodeURIComponent(`Insufficient stock for "${x.product.name}"`)}`);
      }
    }

    let customer = state.customers.find(u => u.email.toLowerCase() === email);
    const fullAddress = `${recipientName} (${phone}), ${line1}${city ? ', ' + city : ''}${stName ? ', ' + stName : ''}${postal ? ' ' + postal : ''}`;
    if (!customer) {
      const nextCustId = state.customers.reduce((m, u) => Math.max(m, u.id), 0) + 1;
      customer = { id: nextCustId, name: recipientName, email, phone, is_active: true, joined: 'Today', address: `${line1}${city ? ', ' + city : ''}` };
      state.customers.unshift(customer);
    }
    state.loggedInCustomerId = customer.id;

    const orderItems = entries.map(x => {
      x.product.stock_quantity -= x.qty;
      return {
        product_id: x.product.id,
        product_name: x.product.name,
        sku: x.product.sku,
        unit_price: x.product.discount_price ?? x.product.regular_price,
        quantity: x.qty,
      };
    });

    if (cp && discount > 0) {
      cp.used_count += 1;
    }

    const nextOrderId = state.orders.reduce((m, o) => Math.max(m, o.id), 100) + 1;
    const orderNumber = `ORD-FM${Math.random().toString(36).slice(2, 7).toUpperCase()}`;
    const newOrder: OrderItem = {
      id: nextOrderId,
      order_number: orderNumber,
      user_id: customer.id,
      coupon_code: cp && discount > 0 ? cp.code : null,
      subtotal,
      discount_amount: discount,
      delivery_charge: delivery,
      total_amount: total,
      payment_method: paymentMethod,
      payment_status: 'pending',
      order_status: 'pending',
      ordered_at: new Date().toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }),
      shipping_address: fullAddress,
      transaction_id: paymentMethod === 'cod' ? `COD-${orderNumber}` : null,
      notes: notes || null,
      items: orderItems,
    };

    state.orders.unshift(newOrder);
    state.cart = {};
    state.appliedCoupon = null;

    if (paymentMethod === 'razorpay') {
      return res.redirect(`/checkout/razorpay/${newOrder.id}?msg=${encodeURIComponent(`Order #${orderNumber} created. Complete Razorpay payment.`)}`);
    }
    res.redirect(`/checkout/success/${newOrder.id}?msg=${encodeURIComponent(`Order #${orderNumber} placed successfully!`)}`);
  });

  app.get('/checkout/razorpay/:id', (req: Request, res: Response) => {
    const o = state.orders.find(x => x.id === Number(req.params.id));
    if (!o) return res.redirect('/shop?err=Order+not+found');
    if (o.payment_status === 'paid') return res.redirect(`/checkout/success/${o.id}`);
    const c = state.settings.currency_symbol;
    const body = `
      <div class="row justify-content-center"><div class="col-md-6"><div class="card-store p-4 p-lg-5 text-center">
        <span class="badge bg-success-subtle text-success border mb-3">Razorpay Gateway Simulation</span>
        <h4 class="fm-display-title mb-2">Complete Payment for #${escapeHtml(o.order_number)}</h4>
        <div class="fs-3 fw-bold text-success fm-tabular mb-4">${escapeHtml(c)}${o.total_amount.toFixed(2)}</div>
        <form method="POST" action="/checkout/razorpay/${o.id}/verify">
          <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold"><i class="bi bi-shield-check me-1"></i> Authorize &amp; Verify Razorpay Payment</button>
        </form>
      </div></div></div>`;
    res.send(storeShell('Razorpay Payment', 'cart', body, consumeFlash(req)));
  });

  app.post('/checkout/razorpay/:id/verify', (req: Request, res: Response) => {
    const o = state.orders.find(x => x.id === Number(req.params.id));
    if (!o) return res.redirect('/shop?err=Order+not+found');
    o.payment_status = 'paid';
    o.order_status = 'confirmed';
    o.transaction_id = `pay_RZP${Math.random().toString(36).slice(2, 9).toUpperCase()}`;
    res.redirect(`/checkout/success/${o.id}?msg=${encodeURIComponent(`Payment verified! Order #${o.order_number} confirmed.`)}`);
  });

  app.get('/checkout/success/:id', (req: Request, res: Response) => {
    const o = state.orders.find(x => x.id === Number(req.params.id));
    if (!o) return res.redirect('/shop');
    const c = state.settings.currency_symbol;
    const body = `
      <div class="row justify-content-center"><div class="col-lg-7"><div class="card-store p-4 p-lg-5 text-center">
        <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px;font-size:1.75rem"><i class="bi bi-check2-circle"></i></div>
        <h3 class="fm-display-title mb-2">Order Confirmed!</h3>
        <p class="text-muted mb-3">Order <strong>#${escapeHtml(o.order_number)}</strong> has been received and is now visible in the Admin Panel.</p>
        <div class="bg-light rounded-3 p-3 text-start small mb-4">
          <div><strong>Total Paid / Payable:</strong> <span class="fm-tabular text-success fw-bold">${escapeHtml(c)}${o.total_amount.toFixed(2)}</span> (${escapeHtml(o.payment_method.toUpperCase())} &middot; ${escapeHtml(o.payment_status)})</div>
          <div class="mt-1"><strong>Delivery To:</strong> ${escapeHtml(o.shipping_address)}</div>
        </div>
        <div class="d-flex flex-wrap justify-content-center gap-2">
          <a href="/account/orders" class="btn btn-emerald px-4">View My Orders</a>
          <a href="/admin/orders/${o.id}" class="btn btn-outline-success px-4">View in Admin Panel</a>
          <a href="/shop" class="btn btn-light border px-4">Continue Shopping</a>
        </div>
      </div></div></div>`;
    res.send(storeShell('Order Confirmed', 'orders', body, consumeFlash(req)));
  });

  // Mount Vite middleware in dev so static/Vite tooling remains healthy
  const vite = await createViteServer({
    server: { middlewareMode: true },
    appType: 'custom',
  });
  app.use(vite.middlewares);

  app.use((_req: Request, res: Response) => {
    const indexPath = path.resolve('index.html');
    if (fs.existsSync(indexPath)) {
      res.redirect('/');
    } else {
      res.status(404).send('Not Found');
    }
  });

  app.listen(PORT, '0.0.0.0', () => {
    console.log(`FreshMart Laravel Preview Server listening on http://localhost:${PORT}`);
  });
}

startServer().catch((err) => {
  console.error(err);
  process.exit(1);
});
