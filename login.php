<?php
// login.php
require_once "db.php";

$message = "";

if (isset($_POST['login'])) {
    $input = trim($_POST['input']);
    $password_input = trim($_POST['password']);

    $sql = "SELECT u.*, r.name AS role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.username = ? OR u.email = ?";
    $user = fetchOne($conn, $sql, "ss", [$input, $input]);

    if ($user) {
        if ($password_input === $user['password_hash']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];

            $role = strtolower($user['role_name']);
            if ($role === 'client') {
                header("Location: client_products.php");
            } elseif ($role === 'employee') {
                header("Location: employee.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;
        } else {
            $message = "ACCESS DENIED: Invalid credentials. 2 attempts remaining";
        }
    } else {
        $message = "NO CREDENTIALS ON FILE: User not found in system";
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>WAREHOUSE ACCESS TERMINAL | Smart Stock ERP</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@300;400;500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ===== RESET & BASE ===== */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --industrial-gray: #1a1d23;
    --metal-surface: #2a2f3a;
    --safety-orange: #FF6B35;
    --led-blue: #00d4ff;
    --led-green: #00ff88;
    --led-red: #ff3e3e;
    --text-primary: #e8eaed;
    --text-secondary: #9aa0a6;
    --grid-color: rgba(0, 212, 255, 0.1);
    --grid-glow: rgba(0, 212, 255, 0.3);
}

body {
    font-family: 'Inter', sans-serif;
    background-color: var(--industrial-gray);
    color: var(--text-primary);
    min-height: 100vh;
    overflow: hidden;
    position: relative;
}

/* ===== WAREHOUSE GRID BACKGROUND ===== */
.warehouse-grid {
    position: fixed;
    top: 0;
    left: 0;
    width: 200vw;
    height: 200vh;
    background-image: 
        linear-gradient(var(--grid-color) 1px, transparent 1px),
        linear-gradient(90deg, var(--grid-color) 1px, transparent 1px);
    background-size: 60px 60px;
    animation: gridScroll 40s linear infinite;
    opacity: 0.6;
    z-index: -1;
}

.grid-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 20% 50%, transparent 30%, var(--industrial-gray) 70%);
    z-index: -1;
}

@keyframes gridScroll {
    0% { transform: translate(0, 0); }
    100% { transform: translate(-60px, -60px); }
}

/* ===== SECURITY GATES ===== */
.security-gate {
    position: fixed;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--led-blue), transparent);
    box-shadow: 0 0 20px var(--led-blue);
    z-index: 10;
    animation: gateScan 3s ease-in-out infinite;
}

.security-gate.top {
    top: 0;
    animation-delay: 0s;
}

.security-gate.bottom {
    bottom: 0;
    animation-delay: 1.5s;
}

@keyframes gateScan {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 1; }
}

/* ===== TERMINAL CONTAINER ===== */
.terminal-container {
    position: relative;
    width: 100%;
    max-width: 500px;
    margin: 4rem auto;
    padding: 2.5rem;
    background: linear-gradient(145deg, var(--metal-surface), #222730);
    border-radius: 4px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 
        0 0 0 1px rgba(0, 0, 0, 0.5),
        0 20px 60px rgba(0, 0, 0, 0.6),
        inset 0 1px 0 rgba(255, 255, 255, 0.1);
    z-index: 2;
    transform-style: preserve-3d;
}

/* Brushed metal effect */
.terminal-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 100%;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255, 255, 255, 0.03) 50%,
        transparent 100%
    );
    border-radius: 4px;
    pointer-events: none;
}

/* LED strip lighting */
.led-strip {
    position: absolute;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, 
        transparent,
        var(--led-blue),
        var(--led-green),
        var(--led-blue),
        transparent
    );
    filter: blur(1px);
    opacity: 0.8;
    animation: ledPulse 2s ease-in-out infinite;
}

.led-strip.top {
    top: -1px;
}

.led-strip.bottom {
    bottom: -1px;
    animation-delay: 1s;
}

@keyframes ledPulse {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 1; }
}

/* ===== HEADER & STATUS ===== */
.terminal-header {
    text-align: center;
    margin-bottom: 2.5rem;
    position: relative;
}

.system-logo {
    font-size: 3rem;
    color: var(--safety-orange);
    margin-bottom: 1rem;
    filter: drop-shadow(0 0 10px rgba(255, 107, 53, 0.5));
    animation: logoGlow 3s ease-in-out infinite;
}

@keyframes logoGlow {
    0%, 100% { filter: drop-shadow(0 0 10px rgba(255, 107, 53, 0.5)); }
    50% { filter: drop-shadow(0 0 20px rgba(255, 107, 53, 0.8)); }
}

.terminal-header h1 {
    font-family: 'Roboto Mono', monospace;
    font-size: 1.4rem;
    font-weight: 500;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 0.5rem;
    color: var(--led-blue);
}

.terminal-header p {
    color: var(--text-secondary);
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

/* System status indicators */
.system-status {
    display: flex;
    justify-content: center;
    gap: 2rem;
    margin-top: 1.5rem;
}

.status-indicator {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: var(--text-secondary);
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    animation: statusPulse 2s infinite;
}

.status-dot.active {
    background-color: var(--led-green);
    box-shadow: 0 0 10px var(--led-green);
}

.status-dot.idle {
    background-color: var(--led-blue);
    box-shadow: 0 0 10px var(--led-blue);
    animation-delay: 0.5s;
}

@keyframes statusPulse {
    0%, 100% { opacity: 0.5; transform: scale(1); }
    50% { opacity: 1; transform: scale(1.2); }
}

/* ===== CLOCK DISPLAY ===== */
.industrial-clock {
    position: absolute;
    top: 1.5rem;
    right: 1.5rem;
    font-family: 'Roboto Mono', monospace;
    font-size: 0.9rem;
    color: var(--led-green);
    background: rgba(0, 0, 0, 0.3);
    padding: 0.5rem 1rem;
    border-radius: 4px;
    border: 1px solid rgba(0, 212, 255, 0.2);
    animation: clockTick 1s infinite;
}

@keyframes clockTick {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.8; }
}

/* ===== FORM ELEMENTS ===== */
.login-form {
    position: relative;
}

.form-group {
    margin-bottom: 2rem;
    position: relative;
}

.field-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: 'Roboto Mono', monospace;
    font-size: 0.9rem;
    color: var(--text-secondary);
    margin-bottom: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.terminal-input {
    width: 100%;
    padding: 1rem 1.25rem;
    background: rgba(0, 0, 0, 0.4);
    border: 2px solid rgba(255, 255, 255, 0.1);
    border-radius: 4px;
    color: var(--text-primary);
    font-family: 'Roboto Mono', monospace;
    font-size: 1rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}

.terminal-input:focus {
    outline: none;
    border-color: var(--safety-orange);
    box-shadow: 
        0 0 0 3px rgba(255, 107, 53, 0.2),
        inset 0 0 20px rgba(255, 107, 53, 0.1);
    transform: translateY(-2px);
    animation: inputPulse 1.5s infinite;
}

.terminal-input:hover {
    border-color: rgba(255, 107, 53, 0.3);
}

@keyframes inputPulse {
    0%, 100% { box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.2), inset 0 0 20px rgba(255, 107, 53, 0.1); }
    50% { box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.4), inset 0 0 30px rgba(255, 107, 53, 0.2); }
}

/* Barcode effect for username */
.barcode-lines {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    gap: 2px;
    opacity: 0;
    transition: opacity 0.3s;
}

.terminal-input:focus + .barcode-lines {
    opacity: 1;
    animation: scanBarcode 2s infinite;
}

.barcode-line {
    width: 2px;
    height: 20px;
    background: var(--led-blue);
}

@keyframes scanBarcode {
    0% { transform: translateY(-50%) translateX(0); }
    100% { transform: translateY(-50%) translateX(-20px); }
}

/* Password strength visualizer */
.password-strength {
    position: absolute;
    right: -100px;
    top: 50%;
    transform: translateY(-50%);
    width: 80px;
    opacity: 0;
    transition: opacity 0.3s;
}

.terminal-input:focus ~ .password-strength {
    opacity: 1;
}

.strength-bars {
    display: flex;
    gap: 3px;
    align-items: flex-end;
    height: 30px;
}

.strength-bar {
    width: 6px;
    background: var(--led-red);
    border-radius: 2px;
    animation: barFill 0.5s ease-out forwards;
}

.strength-bar:nth-child(2) { animation-delay: 0.1s; height: 40%; }
.strength-bar:nth-child(3) { animation-delay: 0.2s; height: 60%; }
.strength-bar:nth-child(4) { animation-delay: 0.3s; height: 80%; }
.strength-bar:nth-child(5) { animation-delay: 0.4s; height: 100%; background: var(--led-green); }

@keyframes barFill {
    from { height: 0; }
    to { height: var(--target-height); }
}

/* ===== SUBMIT BUTTON ===== */
.submit-container {
    position: relative;
    margin-top: 3rem;
}

.access-button {
    position: relative;
    width: 100%;
    padding: 1.25rem;
    background: linear-gradient(145deg, #2a2f3a, #1a1d23);
    border: 2px solid rgba(255, 107, 53, 0.4);
    border-radius: 4px;
    color: var(--safety-orange);
    font-family: 'Roboto Mono', monospace;
    font-size: 1.1rem;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 1;
}

.access-button:hover {
    border-color: var(--safety-orange);
    color: #fff;
    transform: translateY(-3px);
    box-shadow: 
        0 10px 30px rgba(255, 107, 53, 0.3),
        0 0 0 1px rgba(255, 107, 53, 0.2);
}

.access-button:hover::before {
    transform: translateX(100%);
}

.access-button::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, 
        transparent,
        rgba(255, 107, 53, 0.2),
        transparent
    );
    transition: transform 0.6s ease;
    z-index: -1;
}

/* Conveyor belt effect */
.conveyor-stripes {
    position: absolute;
    top: 0;
    left: 0;
    width: 200%;
    height: 100%;
    background: repeating-linear-gradient(
        90deg,
        transparent,
        transparent 40px,
        rgba(255, 107, 53, 0.1) 40px,
        rgba(255, 107, 53, 0.1) 80px
    );
    opacity: 0;
    transition: opacity 0.3s;
    animation: conveyorMove 1s linear infinite;
}

.access-button:hover .conveyor-stripes {
    opacity: 1;
}

@keyframes conveyorMove {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

/* Warning lights */
.warning-light {
    position: absolute;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--led-red);
    box-shadow: 0 0 15px var(--led-red);
    opacity: 0;
    animation: warningFlash 1s infinite;
}

.warning-light:nth-child(1) { top: -6px; left: 20%; }
.warning-light:nth-child(2) { top: -6px; right: 20%; }
.warning-light:nth-child(3) { bottom: -6px; left: 20%; animation-delay: 0.5s; }
.warning-light:nth-child(4) { bottom: -6px; right: 20%; animation-delay: 0.5s; }

.access-button:hover .warning-light {
    opacity: 1;
}

@keyframes warningFlash {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 1; }
}

/* ===== ERROR MESSAGES ===== */
.alert-terminal {
    background: rgba(255, 62, 62, 0.1);
    border: 1px solid rgba(255, 62, 62, 0.3);
    border-left: 4px solid var(--led-red);
    padding: 1rem 1.25rem;
    margin-bottom: 2rem;
    border-radius: 4px;
    font-family: 'Roboto Mono', monospace;
    font-size: 0.9rem;
    animation: alertPulse 2s infinite;
}

@keyframes alertPulse {
    0%, 100% { border-color: rgba(255, 62, 62, 0.3); }
    50% { border-color: rgba(255, 62, 62, 0.8); }
}

/* ===== FOOTER ===== */
.terminal-footer {
    text-align: center;
    margin-top: 2.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--text-secondary);
    font-size: 0.8rem;
}

/* ===== WAREHOUSE AMBIENT ANIMATIONS ===== */
.ambient-animation {
    position: fixed;
    pointer-events: none;
    z-index: 1;
}

/* Forklift */
.forklift {
    position: absolute;
    bottom: 20%;
    left: -100px;
    width: 80px;
    height: 40px;
    animation: forkliftDrive 25s linear infinite;
}

.forklift::before {
    content: '🚜';
    font-size: 2rem;
    filter: brightness(0.8);
}

@keyframes forkliftDrive {
    0% { left: -100px; }
    100% { left: calc(100vw + 100px); }
}

/* Floating boxes */
.floating-box {
    position: absolute;
    width: 40px;
    height: 40px;
    background: rgba(255, 107, 53, 0.1);
    border: 1px solid rgba(255, 107, 53, 0.3);
    animation: floatBox 20s infinite linear;
}

.floating-box:nth-child(1) { top: 20%; left: 10%; animation-delay: 0s; }
.floating-box:nth-child(2) { top: 40%; right: 15%; animation-delay: 5s; }
.floating-box:nth-child(3) { top: 60%; left: 20%; animation-delay: 10s; }
.floating-box:nth-child(4) { top: 30%; right: 25%; animation-delay: 15s; }

@keyframes floatBox {
    0%, 100% { transform: translateY(0) rotate(0); }
    25% { transform: translateY(-20px) rotate(90deg); }
    50% { transform: translateY(0) rotate(180deg); }
    75% { transform: translateY(20px) rotate(270deg); }
}

/* Laser scan effect */
.laser-scan {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--led-blue), transparent);
    box-shadow: 0 0 20px var(--led-blue);
    animation: laserSweep 10s infinite linear;
    opacity: 0.3;
    z-index: 0;
}

@keyframes laserSweep {
    0% { top: 0; }
    100% { top: 100vh; }
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .terminal-container {
        margin: 2rem 1rem;
        padding: 2rem 1.5rem;
    }
    
    .password-strength {
        display: none;
    }
    
    .industrial-clock {
        position: relative;
        top: 0;
        right: 0;
        margin-bottom: 1rem;
    }
}

/* ===== REDUCED MOTION SUPPORT ===== */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
</style>
</head>
<body>
<!-- Warehouse Grid Background -->
<div class="warehouse-grid"></div>
<div class="grid-overlay"></div>

<!-- Security Gates -->
<div class="security-gate top"></div>
<div class="security-gate bottom"></div>

<!-- Laser Scan -->
<div class="laser-scan"></div>

<!-- Ambient Animations -->
<div class="ambient-animation">
    <div class="forklift"></div>
    <div class="floating-box"></div>
    <div class="floating-box"></div>
    <div class="floating-box"></div>
    <div class="floating-box"></div>
</div>

<!-- Main Terminal -->
<div class="terminal-container">
    <!-- LED Strips -->
    <div class="led-strip top"></div>
    <div class="led-strip bottom"></div>
    
    <!-- Industrial Clock -->
    <div class="industrial-clock" id="liveClock">--:--:--</div>
    
    <!-- Terminal Header -->
    <div class="terminal-header">
        <div class="system-logo">
            <i class="fas fa-industry"></i>
        </div>
        <h1>WAREHOUSE ACCESS TERMINAL</h1>
        <p>Secure Inventory Management System v3.2</p>
        
        <div class="system-status">
            <div class="status-indicator">
                <div class="status-dot active"></div>
                <span>DATABASE ONLINE</span>
            </div>
            <div class="status-indicator">
                <div class="status-dot idle"></div>
                <span>AUTHENTICATION READY</span>
            </div>
        </div>
    </div>
    
    <!-- Error Message (PHP Generated) -->
    <?php if($message != ""): ?>
        <div class="alert-terminal">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?= htmlspecialchars($message) ?></span>
        </div>
    <?php endif; ?>
    
    <!-- Login Form -->
    <form method="post" class="login-form">
        <!-- Username Field -->
        <div class="form-group">
            <label class="field-label">
                <i class="fas fa-id-badge"></i>
                ACCESS IDENTIFIER
            </label>
            <input type="text" 
                   name="input" 
                   class="terminal-input" 
                   placeholder="ENTER USERNAME OR RFID" 
                   required
                   autocomplete="off">
            <div class="barcode-lines">
                <div class="barcode-line"></div>
                <div class="barcode-line"></div>
                <div class="barcode-line"></div>
                <div class="barcode-line"></div>
                <div class="barcode-line"></div>
            </div>
        </div>
        
        <!-- Password Field -->
        <div class="form-group">
            <label class="field-label">
                <i class="fas fa-key"></i>
                SECURITY CLEARANCE
            </label>
            <input type="password" 
                   name="password" 
                   class="terminal-input" 
                   placeholder="ENTER ACCESS CODE" 
                   required>
            <div class="password-strength">
                <div class="strength-bars">
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                </div>
            </div>
        </div>
        
        <!-- Submit Button -->
        <div class="submit-container">
            <button type="submit" name="login" class="access-button">
                <span>SCAN ACCESS CARD</span>
                <div class="conveyor-stripes"></div>
                <!-- Warning Lights -->
                <div class="warning-light"></div>
                <div class="warning-light"></div>
                <div class="warning-light"></div>
                <div class="warning-light"></div>
            </button>
        </div>
    </form>
    
    <!-- Terminal Footer -->
    <div class="terminal-footer">
        <div class="shift-indicator" id="shiftIndicator">
            <i class="fas fa-clock"></i>
            <span>SHIFT STATUS: DAY SHIFT ACTIVE</span>
        </div>
        <div style="margin-top: 0.5rem; opacity: 0.6;">
            <small>© <?= date('Y') ?> SMART STOCK ERP | WAREHOUSE MANAGEMENT SYSTEM</small>
        </div>
    </div>
</div>

<!-- JavaScript for Interactive Animations -->
<script>
// Live Clock
function updateClock() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('fr-FR', { 
        hour12: false,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    document.getElementById('liveClock').textContent = timeString;
    
    // Update shift indicator
    const hours = now.getHours();
    const shiftIndicator = document.getElementById('shiftIndicator');
    const shiftSpan = shiftIndicator.querySelector('span');
    
    if (hours >= 6 && hours < 18) {
        shiftSpan.textContent = 'SHIFT STATUS: DAY SHIFT ACTIVE';
        shiftIndicator.style.color = '#00ff88';
    } else {
        shiftSpan.textContent = 'SHIFT STATUS: NIGHT SHIFT ACTIVE';
        shiftIndicator.style.color = '#00d4ff';
    }
}

// Real-time barcode generation on username input
const usernameInput = document.querySelector('input[name="input"]');
usernameInput.addEventListener('input', function(e) {
    const barcodeLines = document.querySelectorAll('.barcode-line');
    const value = e.target.value;
    
    barcodeLines.forEach((line, index) => {
        // Vary line height based on character code
        if (value.length > index) {
            const charCode = value.charCodeAt(index) || 65;
            const height = 15 + (charCode % 20);
            line.style.height = `${height}px`;
            line.style.background = `hsl(${charCode % 360}, 80%, 60%)`;
        } else {
            line.style.height = '20px';
            line.style.background = 'var(--led-blue)';
        }
    });
});

// Password strength animation
const passwordInput = document.querySelector('input[name="password"]');
passwordInput.addEventListener('input', function(e) {
    const strengthBars = document.querySelectorAll('.strength-bar');
    const length = e.target.value.length;
    
    strengthBars.forEach((bar, index) => {
        if (index < length / 3) {
            bar.style.background = index < 3 ? 'var(--led-red)' : 
                                  index < 4 ? '#ffcc00' : 'var(--led-green)';
            bar.style.opacity = 1;
        } else {
            bar.style.opacity = 0.3;
        }
    });
});

// Submit button state management
const submitButton = document.querySelector('.access-button');
submitButton.addEventListener('click', function(e) {
    if (!usernameInput.value || !passwordInput.value) {
        // If form not complete, trigger warning lights
        this.style.borderColor = 'var(--led-red)';
        this.style.color = 'var(--led-red)';
        
        setTimeout(() => {
            this.style.borderColor = '';
            this.style.color = '';
        }, 1000);
        
        e.preventDefault();
    } else {
        // Form is complete, simulate scanning process
        this.innerHTML = '<span>VERIFYING CLEARANCE...</span>';
        this.style.borderColor = 'var(--led-blue)';
        this.style.color = 'var(--led-blue)';
        
        // Add spinning icon
        const spinner = document.createElement('i');
        spinner.className = 'fas fa-sync-alt fa-spin ms-2';
        this.querySelector('span').appendChild(spinner);
    }
});

// Initialize clock and update every second
updateClock();
setInterval(updateClock, 1000);

// Add random ambient sounds (visual only)
setInterval(() => {
    const forklift = document.querySelector('.forklift');
    forklift.style.animationPlayState = 'running';
    
    setTimeout(() => {
        forklift.style.animationPlayState = 'paused';
    }, 100);
}, 3000);

// Initialize password strength bars
document.querySelectorAll('.strength-bar').forEach((bar, index) => {
    bar.style.setProperty('--target-height', `${(index + 1) * 20}%`);
});
</script>
</body>
</html>