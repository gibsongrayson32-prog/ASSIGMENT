// config.js - Main configuration and data management for Smart Tech Store

// ============================================
// DATA STORAGE MANAGEMENT
// ============================================

const StorageManager = {
    // Initialize all data if not exists
    initializeStorage() {
        if (!localStorage.getItem('smart_tech_users')) {
            localStorage.setItem('smart_tech_users', JSON.stringify([]));
        }
        if (!localStorage.getItem('smart_tech_products')) {
            localStorage.setItem('smart_tech_products', JSON.stringify([]));
        }
        if (!localStorage.getItem('smart_tech_carts')) {
            localStorage.setItem('smart_tech_carts', JSON.stringify({}));
        }
        if (!localStorage.getItem('smart_tech_orders')) {
            localStorage.setItem('smart_tech_orders', JSON.stringify({}));
        }
        if (!localStorage.getItem('smart_tech_admin')) {
            localStorage.setItem('smart_tech_admin', JSON.stringify({ loggedIn: false }));
        }
    },

    // Get all users
    getUsers() {
        return JSON.parse(localStorage.getItem('smart_tech_users')) || [];
    },

    // Save users
    saveUsers(users) {
        localStorage.setItem('smart_tech_users', JSON.stringify(users));
    },

    // Get all products
    getProducts() {
        return JSON.parse(localStorage.getItem('smart_tech_products')) || [];
    },

    // Save products
    saveProducts(products) {
        localStorage.setItem('smart_tech_products', JSON.stringify(products));
    },

    // Get carts
    getCarts() {
        return JSON.parse(localStorage.getItem('smart_tech_carts')) || {};
    },

    // Save carts
    saveCarts(carts) {
        localStorage.setItem('smart_tech_carts', JSON.stringify(carts));
    },

    // Get orders
    getOrders() {
        return JSON.parse(localStorage.getItem('smart_tech_orders')) || {};
    },

    // Save orders
    saveOrders(orders) {
        localStorage.setItem('smart_tech_orders', JSON.stringify(orders));
    },

    // Get admin status
    getAdminStatus() {
        return JSON.parse(localStorage.getItem('smart_tech_admin')) || { loggedIn: false };
    },

    // Save admin status
    saveAdminStatus(status) {
        localStorage.setItem('smart_tech_admin', JSON.stringify(status));
    }
};

// ============================================
// USER MANAGEMENT
// ============================================

const UserManager = {
    // Register new user
    register(name, email, password) {
        const users = StorageManager.getUsers();
        
        // Check if user already exists
        if (users.some(user => user.email === email)) {
            return { success: false, message: 'Email already registered' };
        }
        
        // Create new user
        const newUser = {
            id: Date.now(),
            name: name,
            email: email,
            password: password, // In real app, hash this!
            created_at: new Date().toISOString()
        };
        
        users.push(newUser);
        StorageManager.saveUsers(users);
        
        // Auto login after registration
        this.setCurrentUser(newUser.id);
        
        return { success: true, user: newUser };
    },

    // Login user
    login(email, password) {
        const users = StorageManager.getUsers();
        const user = users.find(u => u.email === email && u.password === password);
        
        if (user) {
            this.setCurrentUser(user.id);
            return { success: true, user: user };
        }
        
        return { success: false, message: 'Invalid email or password' };
    },

    // Logout user
    logout() {
        localStorage.removeItem('current_user_id');
    },

    // Set current user
    setCurrentUser(userId) {
        localStorage.setItem('current_user_id', userId);
    },

    // Get current user
    getCurrentUser() {
        const userId = localStorage.getItem('current_user_id');
        if (!userId) return null;
        
        const users = StorageManager.getUsers();
        return users.find(user => user.id === parseInt(userId)) || null;
    },

    // Check if user is logged in
    isLoggedIn() {
        return !!this.getCurrentUser();
    },

    // Update user profile
    updateProfile(userId, updates) {
        const users = StorageManager.getUsers();
        const index = users.findIndex(u => u.id === userId);
        
        if (index !== -1) {
            users[index] = { ...users[index], ...updates };
            StorageManager.saveUsers(users);
            return { success: true, user: users[index] };
        }
        
        return { success: false, message: 'User not found' };
    }
};

// ============================================
// PRODUCT MANAGEMENT
// ============================================

const ProductManager = {
    // Get all products
    getAllProducts() {
        return StorageManager.getProducts();
    },

    // Get product by ID
    getProductById(id) {
        const products = StorageManager.getProducts();
        return products.find(p => p.id === id);
    },

    // Get products by category
    getProductsByCategory(category) {
        const products = StorageManager.getProducts();
        return products.filter(p => p.category === category);
    },

    // Get products by gender
    getProductsByGender(gender) {
        const products = StorageManager.getProducts();
        return products.filter(p => p.gender === gender);
    },

    // Search products
    searchProducts(query) {
        const products = StorageManager.getProducts();
        query = query.toLowerCase();
        
        return products.filter(p => 
            p.name.toLowerCase().includes(query) ||
            p.brand.toLowerCase().includes(query) ||
            p.description.toLowerCase().includes(query)
        );
    }
};

// ============================================
// CART MANAGEMENT
// ============================================

const CartManager = {
    // Get cart for user
    getCart(userId) {
        const carts = StorageManager.getCarts();
        return carts[userId] || { items: [], item_count: 0, total: 0 };
    },

    // Save cart for user
    saveCart(userId, cart) {
        const carts = StorageManager.getCarts();
        carts[userId] = cart;
        StorageManager.saveCarts(carts);
    },

    // Add item to cart
    addToCart(userId, productId, quantity = 1) {
        const cart = this.getCart(userId);
        const product = ProductManager.getProductById(productId);
        
        if (!product) {
            return false;
        }
        
        // Check if item already in cart
        const existingItemIndex = cart.items.findIndex(item => item.product_id === productId);
        
        if (existingItemIndex !== -1) {
            // Update quantity
            cart.items[existingItemIndex].quantity += quantity;
        } else {
            // Add new item
            cart.items.push({
                id: Date.now(),
                product_id: productId,
                product_name: product.name,
                product_category: product.category,
                price: product.price,
                quantity: quantity
            });
        }
        
        // Update cart totals
        this.updateCartTotals(cart);
        this.saveCart(userId, cart);
        
        return true;
    },

    // Remove item from cart
    removeFromCart(userId, cartItemId) {
        const cart = this.getCart(userId);
        cart.items = cart.items.filter(item => item.id !== cartItemId);
        
        this.updateCartTotals(cart);
        this.saveCart(userId, cart);
        
        return true;
    },

    // Update item quantity
    updateQuantity(userId, cartItemId, newQuantity) {
        if (newQuantity < 1) {
            return this.removeFromCart(userId, cartItemId);
        }
        
        const cart = this.getCart(userId);
        const itemIndex = cart.items.findIndex(item => item.id === cartItemId);
        
        if (itemIndex !== -1) {
            cart.items[itemIndex].quantity = newQuantity;
            this.updateCartTotals(cart);
            this.saveCart(userId, cart);
        }
        
        return true;
    },

    // Update cart totals
    updateCartTotals(cart) {
        cart.item_count = cart.items.reduce((sum, item) => sum + item.quantity, 0);
        cart.total = cart.items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },

    // Clear cart
    clearCart(userId) {
        this.saveCart(userId, { items: [], item_count: 0, total: 0 });
    },

    // Get cart summary for checkout
    getCartSummary(userId) {
        const cart = this.getCart(userId);
        const subtotal = cart.total;
        const shipping = 10.00;
        const tax = subtotal * 0.08;
        const total = subtotal + shipping + tax;
        
        return {
            items: cart.items,
            subtotal: subtotal.toFixed(2),
            shipping: shipping.toFixed(2),
            tax: tax.toFixed(2),
            total: total.toFixed(2)
        };
    }
};

// ============================================
// ORDER MANAGEMENT
// ============================================

const OrderManager = {
    // Place new order
    placeOrder(userId, shippingInfo) {
        const cart = CartManager.getCart(userId);
        
        if (cart.items.length === 0) {
            return { success: false, message: 'Cart is empty' };
        }
        
        const order = {
            id: Date.now(),
            user_id: userId,
            items: [...cart.items],
            shipping_info: shippingInfo,
            total_price: cart.total + 10 + (cart.total * 0.08), // Including shipping and tax
            status: 'pending',
            created_at: new Date().toISOString(),
            updated_at: new Date().toISOString()
        };
        
        // Save order
        const orders = StorageManager.getOrders();
        if (!orders[userId]) {
            orders[userId] = [];
        }
        orders[userId].push(order);
        StorageManager.saveOrders(orders);
        
        // Clear cart after order
        CartManager.clearCart(userId);
        
        return { success: true, order_id: order.id, order: order };
    },

    // Get orders for user
    getOrders(userId) {
        const orders = StorageManager.getOrders();
        return orders[userId] || [];
    },

    // Get specific order
    getOrder(userId, orderId) {
        const orders = this.getOrders(userId);
        return orders.find(order => order.id === orderId);
    },

    // Update order status
    updateOrderStatus(userId, orderId, status) {
        const orders = this.getOrders(userId);
        const orderIndex = orders.findIndex(order => order.id === orderId);
        
        if (orderIndex !== -1) {
            orders[orderIndex].status = status;
            orders[orderIndex].updated_at = new Date().toISOString();
            
            const allOrders = StorageManager.getOrders();
            allOrders[userId] = orders;
            StorageManager.saveOrders(allOrders);
            
            return { success: true, order: orders[orderIndex] };
        }
        
        return { success: false, message: 'Order not found' };
    }
};

// ============================================
// ADMIN MANAGEMENT
// ============================================

const AdminManager = {
    // Admin credentials (hardcoded for demo)
    adminCredentials: {
        email: 'admin@store.com',
        password: 'admin123'
    },

    // Login as admin
    login(email, password) {
        if (email === this.adminCredentials.email && password === this.adminCredentials.password) {
            StorageManager.saveAdminStatus({ loggedIn: true });
            return { success: true };
        }
        
        return { success: false, message: 'Invalid admin credentials' };
    },

    // Logout admin
    logout() {
        StorageManager.saveAdminStatus({ loggedIn: false });
    },

    // Check if admin is logged in
    isAdminLoggedIn() {
        const status = StorageManager.getAdminStatus();
        return status.loggedIn === true;
    },

    // Add new product
    addProduct(productData) {
        const products = StorageManager.getProducts();
        
        const newProduct = {
            id: Date.now(),
            ...productData,
            validated: productData.validated || false,
            rejected: false,
            rejection_reason: '',
            created_at: new Date().toISOString()
        };
        
        products.push(newProduct);
        StorageManager.saveProducts(products);
        
        return { success: true, product: newProduct };
    },

    // Update product
    updateProduct(productId, updates) {
        const products = StorageManager.getProducts();
        const index = products.findIndex(p => p.id === productId);
        
        if (index !== -1) {
            products[index] = { ...products[index], ...updates };
            StorageManager.saveProducts(products);
            return { success: true, product: products[index] };
        }
        
        return { success: false, message: 'Product not found' };
    },

    // Delete product
    deleteProduct(productId) {
        const products = StorageManager.getProducts();
        const filteredProducts = products.filter(p => p.id !== productId);
        
        StorageManager.saveProducts(filteredProducts);
        return { success: true };
    },

    // Validate product
    validateProduct(productId) {
        const products = StorageManager.getProducts();
        const index = products.findIndex(p => p.id === productId);
        
        if (index !== -1) {
            products[index].validated = true;
            products[index].rejected = false;
            products[index].rejection_reason = '';
            StorageManager.saveProducts(products);
            return { success: true, product: products[index] };
        }
        
        return { success: false, message: 'Product not found' };
    },

    // Reject product
    rejectProduct(productId, reason) {
        const products = StorageManager.getProducts();
        const index = products.findIndex(p => p.id === productId);
        
        if (index !== -1) {
            products[index].validated = false;
            products[index].rejected = true;
            products[index].rejection_reason = reason;
            StorageManager.saveProducts(products);
            return { success: true, product: products[index] };
        }
        
        return { success: false, message: 'Product not found' };
    },

    // Get all products for admin
    getAllProductsForAdmin() {
        return StorageManager.getProducts();
    }
};

// ============================================
// INITIALIZATION
// ============================================

function initializeDemoData() {
    StorageManager.initializeStorage();
    
    // Check if demo data already exists
    const products = StorageManager.getProducts();
    const users = StorageManager.getUsers();
    
    // Add demo products if empty
    if (products.length === 0) {
        const demoProducts = [
            {
                id: 1,
                name: "iPhone 14 Pro",
                brand: "Apple",
                category: "phone",
                gender: "unisex",
                price: 999.99,
                stock_quantity: 25,
                description: "Latest iPhone with Dynamic Island and A16 Bionic chip",
                features: ["5G", "128GB", "Pro Camera", "Face ID"],
                validated: true,
                rejected: false,
                created_at: new Date().toISOString()
            },
            {
                id: 2,
                name: "Galaxy Watch 5",
                brand: "Samsung",
                category: "watch",
                gender: "unisex",
                price: 299.99,
                stock_quantity: 50,
                description: "Advanced smartwatch with health monitoring",
                features: ["Sleep Tracking", "GPS", "Blood Pressure", "Waterproof"],
                validated: true,
                rejected: false,
                created_at: new Date().toISOString()
            },
            {
                id: 3,
                name: "Pixel 7 Pro",
                brand: "Google",
                category: "phone",
                gender: "unisex",
                price: 899.99,
                stock_quantity: 30,
                description: "Google's flagship phone with amazing camera",
                features: ["Tensor G2", "5x Zoom", "Android 13", "Wireless Charging"],
                validated: false,
                rejected: false,
                created_at: new Date().toISOString()
            },
            {
                id: 4,
                name: "Fossil Gen 6",
                brand: "Fossil",
                category: "watch",
                gender: "male",
                price: 249.99,
                stock_quantity: 40,
                description: "Classic smartwatch with modern features",
                features: ["Wear OS", "Heart Rate", "NFC", "30m Water Resistant"],
                validated: true,
                rejected: false,
                created_at: new Date().toISOString()
            },
            {
                id: 5,
                name: "Galaxy S23 Ultra",
                brand: "Samsung",
                category: "phone",
                gender: "unisex",
                price: 1199.99,
                stock_quantity: 15,
                description: "Powerful Android phone with S Pen",
                features: ["200MP Camera", "S Pen", "8K Video", "5000mAh Battery"],
                validated: true,
                rejected: false,
                created_at: new Date().toISOString()
            }
        ];
        
        StorageManager.saveProducts(demoProducts);
    }
    
    // Add demo users if empty
    if (users.length === 0) {
        const demoUsers = [
            {
                id: 1001,
                name: "John Customer",
                email: "customer@store.com",
                password: "customer123",
                created_at: new Date().toISOString()
            },
            {
                id: 1002,
                name: "Jane Doe",
                email: "jane@example.com",
                password: "password123",
                created_at: new Date().toISOString()
            }
        ];
        
        StorageManager.saveUsers(demoUsers);
    }
}

// Initialize when script loads
initializeDemoData();

// ============================================
// UTILITY FUNCTIONS
// ============================================

// Update user menu in navigation
function updateUserMenu() {
    const userMenuElements = document.querySelectorAll('#user-menu');
    
    userMenuElements.forEach(userMenu => {
        if (!userMenu) return;
        
        const user = UserManager.getCurrentUser();
        
        if (user) {
            userMenu.innerHTML = `
                Welcome, ${user.name.split(' ')[0]}!
                <a href="profile.html"><i class="fas fa-user"></i> Profile</a>
                <a href="orders.html"><i class="fas fa-shopping-bag"></i> Orders</a>
                <a href="#" onclick="logout()"><i class="fas fa-sign-out-alt"></i> Logout</a>
            `;
        } else {
            userMenu.innerHTML = `
                <a href="login.html"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="register.html"><i class="fas fa-user-plus"></i> Register</a>
            `;
        }
    });
}

// Update cart count in navigation
function updateCartCount() {
    const cartCountElements = document.querySelectorAll('#cart-count');
    
    cartCountElements.forEach(cartCount => {
        const user = UserManager.getCurrentUser();
        
        if (!user) {
            cartCount.textContent = '0';
            return;
        }
        
        const cart = CartManager.getCart(user.id);
        cartCount.textContent = cart.item_count;
    });
}

// Logout function
function logout() {
    UserManager.logout();
    updateUserMenu();
    updateCartCount();
    window.location.href = 'index.html';
}

// Expose functions to global scope for HTML event handlers
window.UserManager = UserManager;
window.ProductManager = ProductManager;
window.CartManager = CartManager;
window.OrderManager = OrderManager;
window.AdminManager = AdminManager;
window.initializeDemoData = initializeDemoData;
window.updateUserMenu = updateUserMenu;
window.updateCartCount = updateCartCount;
window.logout = logout;