/* quiz/admin/style.css */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Login Page */
.login-body {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
.login-container {
    width: 100%;
    max-width: 400px;
    padding: 20px;
}
.login-card {
    background: white;
    border-radius: 20px;
    padding: 40px 30px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    text-align: center;
}
.login-card h1 {
    color: #667eea;
    font-size: 2.5rem;
    margin-bottom: 5px;
}
.login-sub {
    color: #666;
    margin-bottom: 30px;
}
.input-group {
    margin-bottom: 20px;
    text-align: left;
}
.input-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}
.input-group input {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 10px;
    font-size: 1rem;
    transition: 0.3s;
}
.input-group input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
}
.btn-login {
    width: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 12px;
    border-radius: 10px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.2s;
}
.btn-login:hover {
    transform: translateY(-2px);
}
.login-hint {
    margin-top: 20px;
    font-size: 0.8rem;
    color: #888;
}

/* Admin Panel Layout */
.admin-wrapper {
    display: flex;
    min-height: 100vh;
    background: #f4f6f9;
}
.sidebar {
    width: 280px;
    background: #1e293b;
    color: #e2e8f0;
    display: flex;
    flex-direction: column;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
}
.sidebar-header {
    padding: 30px 20px;
    border-bottom: 1px solid #334155;
}
.sidebar-header h2 {
    color: white;
    margin-bottom: 5px;
}
.sidebar-header p {
    font-size: 0.85rem;
    color: #94a3b8;
}
.sidebar-nav {
    flex: 1;
    padding: 20px 0;
}
.nav-link {
    display: flex;
    align-items: center;
    padding: 12px 25px;
    color: #cbd5e1;
    text-decoration: none;
    transition: 0.2s;
    gap: 12px;
}
.nav-link:hover, .nav-link.active {
    background: #334155;
    color: white;
}
.nav-link.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.sidebar-footer {
    padding: 20px;
    border-top: 1px solid #334155;
}
.logout-btn {
    display: block;
    text-align: center;
    background: #ef4444;
    color: white;
    padding: 10px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
}
.main-content {
    flex: 1;
    margin-left: 280px;
    padding: 30px;
}
.page-title {
    font-size: 1.8rem;
    margin-bottom: 25px;
    color: #1e293b;
}

/* Dashboard Stats */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}
.stat-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    transition: transform 0.2s;
}
.stat-card:hover {
    transform: translateY(-3px);
}
.stat-icon {
    font-size: 2.5rem;
    background: #eef2ff;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}
.stat-info h3 {
    font-size: 2rem;
    color: #1e293b;
}
.stat-info p {
    color: #64748b;
}

/* Tables */
.data-table {
    width: 100%;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    border-collapse: collapse;
}
.data-table th {
    background: #f8fafc;
    padding: 14px 16px;
    text-align: left;
    font-weight: 600;
    color: #1e293b;
    border-bottom: 1px solid #e2e8f0;
}
.data-table td {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
}
.badge-public {
    background: #dcfce7;
    color: #15803d;
}
.badge-private {
    background: #fee2e2;
    color: #b91c1c;
}
.action-buttons {
    display: flex;
    gap: 10px;
}
.btn-edit, .btn-delete {
    padding: 5px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.8rem;
    font-weight: 500;
}
.btn-edit {
    background: #e0e7ff;
    color: #4338ca;
}
.btn-delete {
    background: #fee2e2;
    color: #b91c1c;
}

/* Forms */
.form-card {
    background: white;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.form-row {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.form-group {
    flex: 1;
    min-width: 180px;
}
.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #334155;
}
.form-group input, .form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
}
.btn-primary {
    background: #3b82f6;
    color: white;
    border: none;
    padding: 10px 24px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
}
.btn-secondary {
    background: #e2e8f0;
    color: #1e293b;
    padding: 10px 24px;
    border-radius: 8px;
    text-decoration: none;
    margin-left: 10px;
}
.alert {
    padding: 12px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
}
.alert.success {
    background: #dcfce7;
    color: #166534;
}
.alert.error {
    background: #fee2e2;
    color: #991b1b;
}
.table-responsive {
    overflow-x: auto;
}
.full-width {
    width: 100%;
}
@media (max-width: 768px) {
    .sidebar {
        width: 240px;
    }
    .main-content {
        margin-left: 240px;
        padding: 20px;
    }
}



/* Add to existing style.css */

/* Options Grid */
.options-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

/* Filter Bar */
.filter-bar {
    background: white;
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    flex-wrap: wrap;
}

.filter-bar label {
    font-weight: 600;
    color: #334155;
}

.filter-bar select {
    padding: 8px 15px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    min-width: 200px;
}

/* Question Cell */
.question-cell {
    max-width: 250px;
    word-wrap: break-word;
}

/* Correct Option Badge */
.correct-badge {
    background: #dcfce7;
    color: #15803d;
    font-weight: bold;
    text-align: center;
    padding: 4px 8px;
    border-radius: 20px;
    display: inline-block;
    font-size: 0.85rem;
}

/* Textarea */
textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-family: inherit;
    resize: vertical;
}

/* Responsive */
@media (max-width: 1200px) {
    .options-grid {
        grid-template-columns: 1fr;
    }
    
    .data-table {
        font-size: 0.85rem;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 5px;
    }
}

@media (max-width: 768px) {
    .filter-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-bar select {
        width: 100%;
    }
}

/* Add to admin/style.css */

/* Image styling */
.current-image {
    margin-top: 10px;
    padding: 10px;
    background: #f1f5f9;
    border-radius: 8px;
}

.current-image p {
    margin-bottom: 5px;
    font-size: 0.8rem;
    color: #64748b;
}

.current-image small {
    display: block;
    margin-top: 5px;
    font-size: 0.7rem;
}

.image-cell img {
    border: 1px solid #e2e8f0;
    object-fit: cover;
}

/* File input styling */
input[type="file"] {
    padding: 8px 0;
}

input[type="file"]:hover {
    cursor: pointer;
}

/* Add to admin/style.css */

/* User table specific styles */
.bio-cell {
    max-width: 200px;
    word-wrap: break-word;
    font-size: 0.85rem;
    color: #475569;
}

.image-cell img {
    border: 1px solid #e2e8f0;
    object-fit: cover;
}

.no-image {
    color: #94a3b8;
    font-size: 0.75rem;
    background: #f1f5f9;
    padding: 12px 8px;
    border-radius: 8px;
    text-align: center;
}

.user-form textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-family: inherit;
    resize: vertical;
}

.current-image {
    margin-top: 10px;
    padding: 10px;
    background: #f1f5f9;
    border-radius: 8px;
}

.current-image p {
    margin-bottom: 5px;
    font-size: 0.8rem;
    color: #64748b;
}

.current-image small {
    display: block;
    margin-top: 5px;
    font-size: 0.7rem;
}