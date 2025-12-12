<?php
// Shared navbar component for all pages
// Include this file in every page after auth_check.php

$currentPage = basename($_SERVER['PHP_SELF']);
$username = $_SESSION['username'] ?? 'User';
$firstLetter = strtoupper(substr($username, 0, 1));

function isActive($page, $current) {
    return $page === $current ? 'active' : '';
}
?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<!-- Theme Initialization Script (must run before body renders) -->
<script>
    (function() {
        const savedTheme = localStorage.getItem('theme') || 'dark';
        if (savedTheme === 'light') {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    })();
</script>

<!-- Shared Navbar Styles -->
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    /* ==================== CSS VARIABLES FOR THEMES ==================== */
    :root {
        /* Dark Theme (Default) */
        --bg-primary: #0a0f1a;
        --bg-secondary: #0f172a;
        --bg-tertiary: #1e293b;
        --bg-card: rgba(255, 255, 255, 0.03);
        --bg-card-hover: rgba(255, 255, 255, 0.06);
        --bg-glass: rgba(10, 15, 26, 0.85);
        --bg-glass-light: rgba(20, 25, 40, 0.95);
        --bg-input: rgba(255, 255, 255, 0.05);
        --bg-input-focus: rgba(255, 255, 255, 0.08);
        --border-color: rgba(255, 255, 255, 0.08);
        --border-light: rgba(255, 255, 255, 0.06);
        --border-focus: #3b82f6;
        --text-primary: #ffffff;
        --text-secondary: rgba(255, 255, 255, 0.85);
        --text-muted: rgba(255, 255, 255, 0.5);
        --text-hint: rgba(255, 255, 255, 0.35);
        --gradient-mesh-1: rgba(120, 119, 198, 0.3);
        --gradient-mesh-2: rgba(59, 130, 246, 0.25);
        --gradient-mesh-3: rgba(139, 92, 246, 0.2);
        --gradient-mesh-4: rgba(6, 182, 212, 0.15);
        --grid-color: rgba(255, 255, 255, 0.02);
        --shadow-color: rgba(0, 0, 0, 0.4);
        --accent-green: #a3e635;
        --accent-blue: #3b82f6;
        --accent-purple: #8b5cf6;
        --navbar-shadow: 0 4px 30px rgba(0, 0, 0, 0.4);
    }

    /* Light Theme */
    :root[data-theme="light"] {
        --bg-primary: #f1f5f9;
        --bg-secondary: #e2e8f0;
        --bg-tertiary: #cbd5e1;
        --bg-card: rgba(255, 255, 255, 0.9);
        --bg-card-hover: rgba(255, 255, 255, 1);
        --bg-glass: rgba(255, 255, 255, 0.92);
        --bg-glass-light: rgba(255, 255, 255, 0.98);
        --bg-input: rgba(0, 0, 0, 0.05);
        --bg-input-focus: rgba(0, 0, 0, 0.08);
        --border-color: rgba(0, 0, 0, 0.1);
        --border-light: rgba(0, 0, 0, 0.06);
        --border-focus: #3b82f6;
        --text-primary: #1e293b;
        --text-secondary: #334155;
        --text-muted: #64748b;
        --text-hint: #94a3b8;
        --gradient-mesh-1: rgba(120, 119, 198, 0.15);
        --gradient-mesh-2: rgba(59, 130, 246, 0.12);
        --gradient-mesh-3: rgba(139, 92, 246, 0.1);
        --gradient-mesh-4: rgba(6, 182, 212, 0.08);
        --grid-color: rgba(0, 0, 0, 0.03);
        --shadow-color: rgba(0, 0, 0, 0.1);
        --accent-green: #65a30d;
        --accent-blue: #2563eb;
        --accent-purple: #7c3aed;
        --navbar-shadow: 0 4px 30px rgba(0, 0, 0, 0.08);
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        background: var(--bg-primary);
        min-height: 100vh;
        position: relative;
        overflow-x: hidden;
        transition: background 0.4s ease, color 0.4s ease;
    }

    /* Animated Mesh Background */
    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: 
            radial-gradient(ellipse 80% 50% at 20% -20%, var(--gradient-mesh-1) 0%, transparent 50%),
            radial-gradient(ellipse 60% 40% at 80% 0%, var(--gradient-mesh-2) 0%, transparent 50%),
            radial-gradient(ellipse 50% 60% at 0% 100%, var(--gradient-mesh-3) 0%, transparent 50%),
            radial-gradient(ellipse 40% 50% at 100% 100%, var(--gradient-mesh-4) 0%, transparent 50%);
        z-index: 0;
        pointer-events: none;
        transition: background 0.4s ease;
        animation: meshFloat 20s ease-in-out infinite;
    }

    @keyframes meshFloat {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.85; transform: scale(1.02); }
    }

    /* Grid Pattern Overlay */
    body::after {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: 
            linear-gradient(var(--grid-color) 1px, transparent 1px),
            linear-gradient(90deg, var(--grid-color) 1px, transparent 1px);
        background-size: 50px 50px;
        z-index: 0;
        pointer-events: none;
        transition: background 0.4s ease;
    }

    /* ==================== TOP NAVIGATION BAR ==================== */
    .navbar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 85px;
        background: var(--bg-glass);
        backdrop-filter: blur(30px) saturate(200%);
        -webkit-backdrop-filter: blur(30px) saturate(200%);
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 50px;
        border-bottom: 1px solid var(--border-light);
        box-shadow: var(--navbar-shadow);
        transition: background 0.4s ease, box-shadow 0.4s ease, border-color 0.4s ease;
    }

    .navbar::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, 
            transparent, 
            rgba(59, 130, 246, 0.5), 
            rgba(139, 92, 246, 0.5), 
            transparent);
    }

    /* Logo */
    .navbar-brand {
        display: flex;
        align-items: center;
        gap: 18px;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .navbar-brand:hover {
        transform: scale(1.02);
    }

    .brand-icon {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 50%, #06b6d4 100%);
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        color: white;
        box-shadow: 
            0 8px 30px rgba(59, 130, 246, 0.4),
            0 0 0 1px rgba(255, 255, 255, 0.1) inset;
        animation: brandPulse 4s ease-in-out infinite;
        position: relative;
        overflow: hidden;
    }

    .brand-icon::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        animation: iconShine 3s linear infinite;
    }

    @keyframes iconShine {
        0% { transform: translateX(-100%) rotate(45deg); }
        100% { transform: translateX(100%) rotate(45deg); }
    }

    @keyframes brandPulse {
        0%, 100% { 
            box-shadow: 0 8px 30px rgba(59, 130, 246, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            transform: scale(1);
        }
        50% { 
            box-shadow: 0 8px 40px rgba(59, 130, 246, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.2) inset;
            transform: scale(1.02);
        }
    }

    .brand-text {
        display: flex;
        flex-direction: column;
    }

    .brand-name {
        font-size: 28px;
        font-weight: 800;
        color: var(--text-primary);
        letter-spacing: -0.5px;
        line-height: 1.1;
        transition: color 0.4s ease;
    }

    .brand-name span {
        background: linear-gradient(135deg, #3b82f6, #8b5cf6, #06b6d4);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .brand-tagline {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 500;
        letter-spacing: 2px;
        text-transform: uppercase;
        transition: color 0.4s ease;
    }

    /* Navigation Menu */
    .nav-menu {
        display: flex;
        align-items: center;
        gap: 10px;
        list-style: none;
    }

    .nav-item {
        position: relative;
    }

    .nav-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px 26px;
        color: var(--text-muted);
        text-decoration: none;
        border-radius: 16px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 15px;
        font-weight: 600;
        position: relative;
        white-space: nowrap;
        letter-spacing: -0.2px;
    }

    .nav-link::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 16px;
        padding: 1px;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0), rgba(139, 92, 246, 0));
        -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
        mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        transition: all 0.3s ease;
    }

    .nav-link:hover {
        color: var(--text-primary);
        background: var(--bg-card-hover);
    }

    .nav-link:hover::before {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.5), rgba(139, 92, 246, 0.5));
    }

    .nav-link:hover i {
        color: #3b82f6;
        transform: scale(1.15);
    }

    .nav-link.active {
        color: var(--text-primary);
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.1));
    }

    .nav-link.active::before {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.6), rgba(139, 92, 246, 0.6));
    }

    .nav-link.active i {
        color: #3b82f6;
        filter: drop-shadow(0 0 10px rgba(59, 130, 246, 0.8));
    }

    .nav-link i {
        font-size: 20px;
        transition: all 0.3s ease;
        width: 24px;
        text-align: center;
    }

    /* Dropdown Menu */
    .dropdown {
        position: relative;
    }

    .dropdown-toggle::after {
        content: '\f107';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        font-size: 13px;
        margin-left: 10px;
        transition: transform 0.3s ease;
        opacity: 0.6;
    }

    .dropdown:hover .dropdown-toggle::after {
        transform: rotate(180deg);
    }

    .dropdown-menu {
        position: absolute;
        top: calc(100% + 12px);
        left: 50%;
        transform: translateX(-50%) translateY(10px);
        min-width: 260px;
        background: var(--bg-glass-light);
        backdrop-filter: blur(30px);
        -webkit-backdrop-filter: blur(30px);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        padding: 14px;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 25px 50px var(--shadow-color);
        z-index: 1001;
    }

    .dropdown-menu::before {
        content: '';
        position: absolute;
        top: -8px;
        left: 50%;
        transform: translateX(-50%);
        border: 8px solid transparent;
        border-bottom-color: var(--bg-glass-light);
    }

    .dropdown:hover .dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px 20px;
        color: var(--text-secondary);
        text-decoration: none;
        border-radius: 14px;
        transition: all 0.2s ease;
        font-size: 15px;
        font-weight: 500;
    }

    .dropdown-item:hover {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.1));
        color: var(--text-primary);
        transform: translateX(6px);
    }

    .dropdown-item:hover i {
        color: #3b82f6;
        transform: scale(1.15);
    }

    .dropdown-item.active {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(139, 92, 246, 0.15));
        color: var(--text-primary);
    }

    .dropdown-item i {
        width: 24px;
        font-size: 17px;
        transition: all 0.2s ease;
        text-align: center;
    }

    .dropdown-divider {
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--border-color), transparent);
        margin: 12px 0;
    }

    /* User Section */
    .navbar-user {
        display: flex;
        align-items: center;
        gap: 18px;
    }

    /* Theme Toggle Button */
    .theme-toggle {
        width: 54px;
        height: 54px;
        border-radius: 16px;
        background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 32px rgba(59, 130, 246, 0.4);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .theme-toggle:hover {
        transform: scale(1.1) rotate(15deg);
        box-shadow: 0 12px 40px rgba(59, 130, 246, 0.5);
    }

    .theme-toggle i {
        font-size: 20px;
        color: white;
        position: absolute;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .theme-toggle .fa-sun {
        transform: translateY(50px) rotate(-180deg);
        opacity: 0;
    }

    .theme-toggle .fa-moon {
        transform: translateY(0) rotate(0deg);
        opacity: 1;
    }

    :root[data-theme="light"] .theme-toggle .fa-sun {
        transform: translateY(0) rotate(0deg);
        opacity: 1;
    }

    :root[data-theme="light"] .theme-toggle .fa-moon {
        transform: translateY(-50px) rotate(180deg);
        opacity: 0;
    }

    :root[data-theme="light"] .theme-toggle {
        background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%);
        box-shadow: 0 8px 32px rgba(245, 158, 11, 0.4);
    }

    :root[data-theme="light"] .theme-toggle:hover {
        box-shadow: 0 12px 40px rgba(245, 158, 11, 0.5);
    }

    .user-profile {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 12px 24px 12px 12px;
        background: var(--bg-card);
        backdrop-filter: blur(20px);
        border-radius: 60px;
        border: 1px solid var(--border-color);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .user-profile:hover {
        background: var(--bg-card-hover);
        transform: translateY(-3px);
        box-shadow: 0 15px 40px var(--shadow-color);
        border-color: var(--border-color);
    }

    .user-avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #3b82f6, #8b5cf6);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-weight: 700;
        font-size: 18px;
        box-shadow: 
            0 4px 20px rgba(59, 130, 246, 0.4),
            0 0 0 3px rgba(255, 255, 255, 0.1);
    }

    .user-info {
        display: flex;
        flex-direction: column;
    }

    .user-name {
        color: var(--text-primary);
        font-weight: 700;
        font-size: 15px;
        line-height: 1.2;
        transition: color 0.4s ease;
    }

    .user-role {
        color: var(--text-muted);
        font-size: 12px;
        font-weight: 500;
        transition: color 0.4s ease;
    }

    .logout-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.05));
        border: 1px solid rgba(239, 68, 68, 0.2);
        border-radius: 16px;
        color: #f87171;
        text-decoration: none;
        transition: all 0.3s ease;
        font-size: 20px;
    }

    .logout-btn:hover {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(239, 68, 68, 0.1));
        color: #ef4444;
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(239, 68, 68, 0.25);
    }

    /* ==================== MAIN CONTENT ==================== */
    .main-content {
        padding: 120px 50px 50px 50px;
        min-height: 100vh;
        position: relative;
        z-index: 1;
        max-width: 1800px;
        margin: 0 auto;
    }

    /* Page Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 40px;
        flex-wrap: wrap;
        gap: 24px;
    }

    .page-title-section {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .page-title {
        font-size: 36px;
        font-weight: 800;
        color: var(--text-primary);
        letter-spacing: -0.5px;
        transition: color 0.4s ease;
    }

    .page-subtitle {
        color: var(--text-muted);
        font-size: 16px;
        font-weight: 500;
        transition: color 0.4s ease;
    }

    .header-actions {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    /* ==================== BUTTONS ==================== */
    .btn {
        padding: 16px 32px;
        border-radius: 16px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        position: relative;
        overflow: hidden;
        font-family: 'Inter', sans-serif;
    }

    .btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.5s ease;
    }

    .btn:hover::before {
        left: 100%;
    }

    .btn-primary {
        background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
        color: #fff;
        box-shadow: 
            0 4px 25px rgba(59, 130, 246, 0.4),
            0 0 0 1px rgba(255, 255, 255, 0.1) inset;
    }

    .btn-primary:hover {
        transform: translateY(-4px);
        box-shadow: 
            0 12px 35px rgba(59, 130, 246, 0.5),
            0 0 0 1px rgba(255, 255, 255, 0.2) inset;
    }

    .btn-secondary {
        background: var(--bg-input);
        backdrop-filter: blur(10px);
        color: var(--text-primary);
        border: 1px solid var(--border-color);
    }

    .btn-secondary:hover {
        background: var(--bg-card-hover);
        transform: translateY(-3px);
        box-shadow: 0 12px 30px var(--shadow-color);
    }

    .btn-danger {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: #fff;
        box-shadow: 0 4px 25px rgba(239, 68, 68, 0.3);
    }

    .btn-danger:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(239, 68, 68, 0.4);
    }

    .btn-success {
        background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
        color: #fff;
        box-shadow: 0 4px 25px rgba(34, 197, 94, 0.3);
    }

    .btn-success:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(34, 197, 94, 0.4);
    }

    .btn-sm {
        padding: 12px 22px;
        font-size: 14px;
        border-radius: 12px;
    }

    .btn-lg {
        padding: 20px 44px;
        font-size: 17px;
        border-radius: 18px;
    }

    /* ==================== GLASS CARD ==================== */
    .glass-card {
        background: var(--bg-card);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 28px;
        padding: 32px;
        border: 1px solid var(--border-color);
        box-shadow: 0 8px 40px var(--shadow-color);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .glass-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--border-color), transparent);
    }

    .glass-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 25px 60px var(--shadow-color);
        border-color: var(--border-color);
    }

    .card-title {
        font-size: 20px;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 14px;
        transition: color 0.4s ease;
    }

    .card-title i {
        color: #3b82f6;
        font-size: 22px;
    }

    /* ==================== TABLES ==================== */
    .table-container {
        background: var(--bg-card);
        backdrop-filter: blur(20px);
        border-radius: 24px;
        overflow: hidden;
        border: 1px solid var(--border-color);
        box-shadow: 0 8px 40px var(--shadow-color);
        transition: all 0.4s ease;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        background: var(--bg-input);
        color: var(--text-muted);
        font-weight: 600;
        text-align: left;
        padding: 20px 28px;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 1px;
        border-bottom: 1px solid var(--border-color);
        transition: all 0.4s ease;
    }

    td {
        padding: 20px 28px;
        color: var(--text-secondary);
        border-bottom: 1px solid var(--border-light);
        font-size: 15px;
        font-weight: 500;
        transition: all 0.4s ease;
    }

    tr {
        transition: all 0.2s ease;
    }

    tr:hover td {
        background: var(--bg-input);
    }

    tr:last-child td {
        border-bottom: none;
    }

    /* ==================== FORMS ==================== */
    .form-group {
        margin-bottom: 28px;
    }

    .form-group label {
        display: block;
        color: var(--text-secondary);
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 12px;
        transition: color 0.4s ease;
    }

    .form-control {
        width: 100%;
        padding: 18px 24px;
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        color: var(--text-primary);
        font-size: 15px;
        font-family: 'Inter', sans-serif;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .form-control::placeholder {
        color: var(--text-hint);
    }

    .form-control:focus {
        outline: none;
        border-color: #3b82f6;
        background: var(--bg-input-focus);
        box-shadow: 
            0 0 0 4px rgba(59, 130, 246, 0.15),
            0 0 30px rgba(59, 130, 246, 0.1);
    }

    select.form-control {
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='currentColor' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 20px center;
        padding-right: 50px;
    }

    select.form-control option {
        background: var(--bg-secondary);
        color: var(--text-primary);
    }

    /* ==================== BADGES ==================== */
    .badge {
        padding: 10px 18px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .badge-success {
        background: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(34, 197, 94, 0.1));
        color: #86efac;
        border: 1px solid rgba(34, 197, 94, 0.25);
    }

    .badge-warning {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(245, 158, 11, 0.1));
        color: #fcd34d;
        border: 1px solid rgba(245, 158, 11, 0.25);
    }

    .badge-danger {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(239, 68, 68, 0.1));
        color: #fca5a5;
        border: 1px solid rgba(239, 68, 68, 0.25);
    }

    .badge-info {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(59, 130, 246, 0.1));
        color: #93c5fd;
        border: 1px solid rgba(59, 130, 246, 0.25);
    }

    /* ==================== ACTION BUTTONS ==================== */
    .action-buttons {
        display: flex;
        gap: 8px;
        justify-content: center;
    }

    /* ==================== UTILITY CLASSES ==================== */
    .text-muted { color: var(--text-muted); }
    .text-primary { color: var(--text-primary); }
    .text-secondary { color: var(--text-secondary); }

    .action-btn {
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        background: var(--bg-input);
        color: var(--text-muted);
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 14px;
    }

    .action-btn:hover {
        background: rgba(59, 130, 246, 0.2);
        border-color: rgba(59, 130, 246, 0.4);
        color: #3b82f6;
        transform: translateY(-2px);
    }

    .action-btn.delete:hover {
        background: rgba(239, 68, 68, 0.2);
        border-color: rgba(239, 68, 68, 0.4);
        color: #ef4444;
    }

    .action-btn.success:hover {
        background: rgba(34, 197, 94, 0.2);
        border-color: rgba(34, 197, 94, 0.4);
        color: #22c55e;
    }

    .action-btn.ship:hover {
        background: rgba(96, 165, 250, 0.2);
        border-color: rgba(96, 165, 250, 0.4);
        color: #60a5fa;
    }

    .action-btn.approve:hover {
        background: rgba(163, 230, 53, 0.2);
        border-color: rgba(163, 230, 53, 0.4);
        color: #a3e635;
    }

    @keyframes fadeOut {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(-20px); }
    }

    /* ==================== SEARCH BOX ==================== */
    .search-box {
        position: relative;
        max-width: 360px;
    }

    .search-box input {
        width: 100%;
        padding: 16px 24px 16px 56px;
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        color: var(--text-primary);
        font-size: 15px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .search-box input::placeholder {
        color: var(--text-hint);
    }

    .search-box input:focus {
        outline: none;
        border-color: #3b82f6;
        background: var(--bg-input-focus);
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
    }

    .search-box i {
        position: absolute;
        left: 22px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-hint);
        font-size: 17px;
        transition: color 0.4s ease;
    }

    /* ==================== MODALS ==================== */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.85);
        backdrop-filter: blur(10px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        animation: fadeIn 0.3s ease;
    }

    .modal-overlay.active {
        display: flex;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal {
        background: var(--bg-glass-light);
        backdrop-filter: blur(30px);
        border-radius: 28px;
        max-width: 580px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        border: 1px solid var(--border-color);
        box-shadow: 0 35px 70px var(--shadow-color);
        animation: modalSlide 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        transition: background 0.4s ease;
    }

    @keyframes modalSlide {
        from {
            opacity: 0;
            transform: translateY(-50px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .modal-header {
        padding: 32px 36px;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .modal-header h3 {
        color: var(--text-primary);
        font-size: 24px;
        font-weight: 700;
        transition: color 0.4s ease;
    }

    .modal-close {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        width: 46px;
        height: 46px;
        border-radius: 14px;
        color: var(--text-muted);
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 20px;
    }

    .modal-close:hover {
        background: rgba(239, 68, 68, 0.15);
        border-color: rgba(239, 68, 68, 0.3);
        color: #f87171;
    }

    .modal-body {
        padding: 36px;
    }

    .modal-footer {
        padding: 28px 36px;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
        gap: 16px;
    }

    /* ==================== SCROLLBAR ==================== */
    ::-webkit-scrollbar {
        width: 12px;
        height: 12px;
    }

    ::-webkit-scrollbar-track {
        background: var(--bg-input);
    }

    ::-webkit-scrollbar-thumb {
        background: var(--border-color);
        border-radius: 6px;
        transition: background 0.3s ease;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--text-hint);
    }

    /* ==================== ANIMATIONS ==================== */
    @keyframes pageLoad {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeInScale {
        from {
            opacity: 0;
            transform: scale(0.95);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }

    @keyframes shimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }

    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }

    .main-content > * {
        animation: pageLoad 0.6s ease-out backwards;
    }

    .main-content > *:nth-child(1) { animation-delay: 0s; }
    .main-content > *:nth-child(2) { animation-delay: 0.1s; }
    .main-content > *:nth-child(3) { animation-delay: 0.2s; }
    .main-content > *:nth-child(4) { animation-delay: 0.3s; }
    .main-content > *:nth-child(5) { animation-delay: 0.4s; }
    .main-content > *:nth-child(6) { animation-delay: 0.5s; }
    .main-content > *:nth-child(7) { animation-delay: 0.6s; }
    .main-content > *:nth-child(8) { animation-delay: 0.7s; }

    /* Stat cards animation */
    .stat-card, .glass-card {
        animation: fadeInUp 0.5s ease-out backwards;
    }

    .stats-grid .stat-card:nth-child(1) { animation-delay: 0.1s; }
    .stats-grid .stat-card:nth-child(2) { animation-delay: 0.2s; }
    .stats-grid .stat-card:nth-child(3) { animation-delay: 0.3s; }
    .stats-grid .stat-card:nth-child(4) { animation-delay: 0.4s; }
    .stats-grid .stat-card:nth-child(5) { animation-delay: 0.5s; }
    .stats-grid .stat-card:nth-child(6) { animation-delay: 0.6s; }

    /* Table rows animation */
    .table-container tr {
        animation: fadeInUp 0.4s ease-out backwards;
    }

    .table-container tbody tr:nth-child(1) { animation-delay: 0.05s; }
    .table-container tbody tr:nth-child(2) { animation-delay: 0.1s; }
    .table-container tbody tr:nth-child(3) { animation-delay: 0.15s; }
    .table-container tbody tr:nth-child(4) { animation-delay: 0.2s; }
    .table-container tbody tr:nth-child(5) { animation-delay: 0.25s; }

    /* Hover animations */
    .btn:active {
        transform: scale(0.98);
    }

    .nav-link:active {
        transform: scale(0.98);
    }

    /* Float animation for icons */
    .stat-icon {
        animation: float 3s ease-in-out infinite;
    }

    .stat-icon:nth-child(1) { animation-delay: 0s; }
    .stat-icon:nth-child(2) { animation-delay: 0.5s; }
    .stat-icon:nth-child(3) { animation-delay: 1s; }
    .stat-icon:nth-child(4) { animation-delay: 1.5s; }

    /* ==================== MOBILE MENU ==================== */
    .mobile-toggle {
        display: none;
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        width: 54px;
        height: 54px;
        border-radius: 16px;
        color: var(--text-primary);
        cursor: pointer;
        font-size: 24px;
        transition: all 0.3s ease;
    }

    .mobile-toggle:hover {
        background: var(--bg-card-hover);
    }

    /* ==================== RESPONSIVE ==================== */
    @media (max-width: 1400px) {
        .nav-link span {
            display: none;
        }
        
        .nav-link {
            padding: 16px 18px;
        }

        .dropdown-toggle::after {
            display: none;
        }
    }

    @media (max-width: 1100px) {
        .mobile-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .nav-menu {
            position: fixed;
            top: 85px;
            left: 0;
            right: 0;
            background: var(--bg-glass);
            backdrop-filter: blur(30px);
            padding: 28px;
            flex-direction: column;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            transform: translateY(-100%);
            opacity: 0;
            visibility: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            max-height: calc(100vh - 85px);
            overflow-y: auto;
        }

        .nav-menu.active {
            transform: translateY(0);
            opacity: 1;
            visibility: visible;
        }

        .nav-link {
            width: 100%;
            justify-content: flex-start;
            padding: 18px 24px;
        }

        .nav-link span {
            display: inline;
        }

        .dropdown-toggle::after {
            display: inline;
        }

        .dropdown-menu {
            position: static;
            transform: none;
            width: 100%;
            opacity: 1;
            visibility: visible;
            margin-top: 10px;
            box-shadow: none;
            display: none;
            background: var(--bg-input);
        }

        .dropdown.active .dropdown-menu {
            display: block;
        }

        .user-info {
            display: none;
        }

        .user-profile {
            padding: 12px;
        }
    }

    @media (max-width: 640px) {
        .navbar {
            padding: 0 24px;
            height: 75px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            font-size: 22px;
        }

        .brand-name {
            font-size: 24px;
        }

        .brand-tagline {
            display: none;
        }

        .main-content {
            padding: 100px 24px 30px 24px;
        }

        .page-title {
            font-size: 28px;
        }

        .mobile-toggle {
            width: 48px;
            height: 48px;
        }

        .user-avatar {
            width: 42px;
            height: 42px;
        }

        .logout-btn {
            width: 48px;
            height: 48px;
        }
    }
</style>

<!-- Navbar HTML -->
<nav class="navbar">
    <a href="index.php" class="navbar-brand">
        <div class="brand-icon">
            <i class="fas fa-cubes"></i>
        </div>
        <div class="brand-text">
            <div class="brand-name">Inventory<span>360</span></div>
            <div class="brand-tagline">Management System</div>
        </div>
    </a>

    <button class="mobile-toggle" onclick="toggleMobileMenu()">
        <i class="fas fa-bars" id="menuIcon"></i>
    </button>

    <ul class="nav-menu" id="navMenu">
        <li class="nav-item">
            <a href="index.php" class="nav-link <?php echo isActive('index.php', $currentPage); ?>">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="sell_dashboard.php" class="nav-link <?php echo isActive('sell_dashboard.php', $currentPage); ?>">
                <i class="fas fa-cash-register"></i>
                <span>Sell</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="inventory_report.php" class="nav-link <?php echo isActive('inventory_report.php', $currentPage); ?>">
                <i class="fas fa-boxes-stacked"></i>
                <span>Inventory</span>
            </a>
        </li>
        <li class="nav-item dropdown">
            <a href="#" class="nav-link dropdown-toggle">
                <i class="fas fa-chart-pie"></i>
                <span>Reports</span>
            </a>
            <div class="dropdown-menu">
                <a href="Sales_Report_Dashboard.php" class="dropdown-item <?php echo isActive('Sales_Report_Dashboard.php', $currentPage); ?>">
                    <i class="fas fa-chart-bar"></i>
                    Stock Report
                </a>
                <a href="reporting.php" class="dropdown-item <?php echo isActive('reporting.php', $currentPage); ?>">
                    <i class="fas fa-chart-line"></i>
                    Analytics
                </a>
                <div class="dropdown-divider"></div>
                <a href="buy_report.php" class="dropdown-item <?php echo isActive('buy_report.php', $currentPage); ?>">
                    <i class="fas fa-cart-shopping"></i>
                    Buy Report
                </a>
                <a href="payment_report.php" class="dropdown-item <?php echo isActive('payment_report.php', $currentPage); ?>">
                    <i class="fas fa-credit-card"></i>
                    Payments
                </a>
            </div>
        </li>
        <li class="nav-item dropdown">
            <a href="#" class="nav-link dropdown-toggle">
                <i class="fas fa-gear"></i>
                <span>Manage</span>
            </a>
            <div class="dropdown-menu">
                <a href="catalog.php" class="dropdown-item <?php echo isActive('catalog.php', $currentPage); ?>">
                    <i class="fas fa-tags"></i>
                    Catalog
                </a>
                <a href="customers.php" class="dropdown-item <?php echo isActive('customers.php', $currentPage); ?>">
                    <i class="fas fa-users"></i>
                    Customers
                </a>
                <div class="dropdown-divider"></div>
                <a href="purchase_order.php" class="dropdown-item <?php echo isActive('purchase_order.php', $currentPage); ?>">
                    <i class="fas fa-file-invoice"></i>
                    Orders
                </a>
                <a href="dispatch_order.php" class="dropdown-item <?php echo isActive('dispatch_order.php', $currentPage); ?>">
                    <i class="fas fa-truck-fast"></i>
                    Dispatch
                </a>
                <div class="dropdown-divider"></div>
                <a href="setup.php" class="dropdown-item <?php echo isActive('setup.php', $currentPage); ?>">
                    <i class="fas fa-sliders"></i>
                    Settings
                </a>
            </div>
        </li>
    </ul>

    <div class="navbar-user">
        <button class="theme-toggle" onclick="toggleTheme()" title="Toggle Theme">
            <i class="fas fa-moon"></i>
            <i class="fas fa-sun"></i>
        </button>
        <div class="user-profile">
            <div class="user-avatar"><?php echo $firstLetter; ?></div>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($username); ?></span>
                <span class="user-role">Administrator</span>
            </div>
        </div>
        <a href="logout.php" class="logout-btn" title="Logout">
            <i class="fas fa-right-from-bracket"></i>
        </a>
    </div>
</nav>

<script>
// Theme Toggle
function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme');
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    // Add transition class for smooth animation
    document.body.classList.add('theme-transitioning');
    
    if (newTheme === 'dark') {
        html.removeAttribute('data-theme');
    } else {
        html.setAttribute('data-theme', newTheme);
    }
    localStorage.setItem('theme', newTheme);
    
    // Remove transition class after animation
    setTimeout(() => {
        document.body.classList.remove('theme-transitioning');
    }, 400);
}

// Load saved theme on page load (backup in case early script didn't run)
function loadTheme() {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    if (savedTheme === 'light') {
        document.documentElement.setAttribute('data-theme', 'light');
    } else {
        document.documentElement.removeAttribute('data-theme');
    }
}

// Initialize theme
loadTheme();

function toggleMobileMenu() {
    const navMenu = document.getElementById('navMenu');
    const menuIcon = document.getElementById('menuIcon');
    navMenu.classList.toggle('active');
    
    if (navMenu.classList.contains('active')) {
        menuIcon.classList.remove('fa-bars');
        menuIcon.classList.add('fa-xmark');
    } else {
        menuIcon.classList.remove('fa-xmark');
        menuIcon.classList.add('fa-bars');
    }
}

// Mobile dropdown toggle
document.querySelectorAll('.dropdown').forEach(dropdown => {
    dropdown.addEventListener('click', function(e) {
        if (window.innerWidth <= 1100) {
            e.preventDefault();
            this.classList.toggle('active');
        }
    });
});

// Close menu when clicking outside
document.addEventListener('click', function(e) {
    if (window.innerWidth <= 1100) {
        const navMenu = document.getElementById('navMenu');
        const mobileToggle = document.querySelector('.mobile-toggle');
        
        if (!navMenu.contains(e.target) && !mobileToggle.contains(e.target)) {
            navMenu.classList.remove('active');
            document.getElementById('menuIcon').classList.remove('fa-xmark');
            document.getElementById('menuIcon').classList.add('fa-bars');
        }
    }
});
</script>
