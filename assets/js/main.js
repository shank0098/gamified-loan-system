// Gamified Loan System JavaScript

document.addEventListener('DOMContentLoaded', function() {
    const spinButton = document.getElementById('spin-btn');
    const userSpinButton = document.getElementById('user-spin-btn');
    const getMoneyButton = document.getElementById('get-money-btn');
    const spinWheel = document.getElementById('spin-wheel');
    
    // Homepage spin (always wins ₹1000)
    if (spinButton && spinWheel) {
        spinButton.addEventListener('click', handleHomepageSpin);
    }
    
    // User spin (for logged in users)
    if (userSpinButton) {
        userSpinButton.addEventListener('click', handleUserSpin);
    }
    
    // Get Money button
    if (getMoneyButton) {
        getMoneyButton.addEventListener('click', function() {
            window.location.href = 'register.php';
        });
    }
    
    // EMI Calculator
    const calculateBtn = document.getElementById('calculate-emi');
    if (calculateBtn) {
        calculateBtn.addEventListener('click', calculateEMI);
    }
});

// Handle homepage spin (always wins ₹1000)
function handleHomepageSpin() {
    const spinButton = document.getElementById('spin-btn');
    const spinWheel = document.getElementById('spin-wheel');
    const getMoneyButton = document.getElementById('get-money-btn');
    
    // Check if button is disabled
    if (spinButton.disabled || spinButton.classList.contains('disabled')) {
        showNotification('Spin wheel is currently disabled. Complete your requirements first!', 'info');
        return;
    }
    
    // Disable button during spin
    spinButton.disabled = true;
    spinButton.textContent = 'Spinning...';
    
    // Add spinning animation
    spinWheel.classList.add('spinning');
    
    // Play spin sound
    playSound('spin');
    
    // Always win after 3 seconds
    setTimeout(() => {
        // Remove spinning animation
        spinWheel.classList.remove('spinning');
        
        // Show celebration
        showConfetti();
        playSound('win');
        showNotification('🎉 Congratulations! You have won ₹1000 help!', 'success');
        
        // Hide spin button and show get money button
        spinButton.style.display = 'none';
        getMoneyButton.style.display = 'block';
        
    }, 3000);
}

// Handle user spin (for logged in users - real loan processing)
function handleUserSpin() {
    const userSpinButton = document.getElementById('user-spin-btn');
    
    // Disable button during spin
    userSpinButton.disabled = true;
    userSpinButton.textContent = 'Spinning...';
    
    // Make API call to process real loan spin
    fetch('api/spin.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'user_spin'
        })
    })
    .then(response => response.json())
    .then(data => {
        handleUserSpinResult(data);
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred. Please try again.', 'error');
        userSpinButton.disabled = false;
        userSpinButton.textContent = 'Spin for Loan';
    });
}

// Handle user spin result (for logged in users)
function handleUserSpinResult(data) {
    const userSpinButton = document.getElementById('user-spin-btn');
    
    if (data.success) {
        if (data.result === 'loan_approved') {
            showConfetti();
            playSound('win');
            showNotification(data.message, 'success');
            // Redirect to dashboard or loan details
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        } else if (data.result === 'deposit_accepted') {
            showConfetti();
            playSound('win');
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'info');
        }
    } else {
        showNotification(data.message, 'error');
    }
    
    // Reset button
    userSpinButton.disabled = false;
    userSpinButton.textContent = 'Spin for Loan';
}

// Reset spin button
function resetSpinButton() {
    const spinButton = document.getElementById('spin-btn');
    spinButton.disabled = false;
    spinButton.textContent = 'Spin Now';
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove notification after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// Show confetti animation
function showConfetti() {
    const confettiContainer = document.createElement('div');
    confettiContainer.className = 'confetti';
    document.body.appendChild(confettiContainer);
    
    // Create confetti pieces
    for (let i = 0; i < 50; i++) {
        const confettiPiece = document.createElement('div');
        confettiPiece.style.position = 'absolute';
        confettiPiece.style.width = '10px';
        confettiPiece.style.height = '10px';
        confettiPiece.style.backgroundColor = getRandomColor();
        confettiPiece.style.left = Math.random() * 100 + '%';
        confettiPiece.style.animationDuration = (Math.random() * 3 + 2) + 's';
        confettiPiece.style.animationName = 'confettiFall';
        confettiContainer.appendChild(confettiPiece);
    }
    
    // Remove confetti after animation
    setTimeout(() => {
        confettiContainer.remove();
    }, 5000);
}

// Get random color for confetti
function getRandomColor() {
    const colors = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57', '#ff9ff3'];
    return colors[Math.floor(Math.random() * colors.length)];
}

// Play sound effect
function playSound(soundType) {
    // This would play actual sound files if available
    // For now, we'll just log the sound type
    console.log(`Playing ${soundType} sound`);
    
    // Example implementation:
    // const audio = new Audio(`assets/sounds/${soundType}.mp3`);
    // audio.play().catch(e => console.log('Sound play failed:', e));
}

// Add confetti fall animation
const style = document.createElement('style');
style.textContent = `
    @keyframes confettiFall {
        0% {
            transform: translateY(-100vh) rotate(0deg);
            opacity: 1;
        }
        100% {
            transform: translateY(100vh) rotate(720deg);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Form validation helper
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else {
            input.classList.remove('error');
        }
    });
    
    return isValid;
}

// EMI Calculator
function calculateEMI() {
    const loanAmount = parseFloat(document.getElementById('loan-amount').value);
    const tenure = parseInt(document.getElementById('tenure').value);
    const resultDiv = document.getElementById('emi-result');
    
    if (!loanAmount || !tenure || loanAmount <= 0 || tenure <= 0) {
        resultDiv.innerHTML = '<h3 style="color: #ff6b6b;">Please enter valid values</h3>';
        return;
    }
    
    // Simple calculation for demonstration
    // For short-term loans, we'll calculate total repayment with interest
    const interestRate = 0.15; // 15% interest for short term
    const totalAmount = loanAmount * (1 + interestRate);
    const dailyEMI = totalAmount / tenure;
    
    resultDiv.innerHTML = `
        <h3>Daily EMI: ₹${dailyEMI.toFixed(2)}</h3>
        <p>Total Amount: ₹${totalAmount.toFixed(2)}</p>
        <p>Interest: ₹${(totalAmount - loanAmount).toFixed(2)}</p>
    `;
}

// File upload preview
function previewFile(input, previewId) {
    const file = input.files[0];
    const preview = document.getElementById(previewId);
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            if (file.type.startsWith('image/')) {
                preview.innerHTML = `<img src="${e.target.result}" style="max-width: 200px; max-height: 200px;">`;
            } else {
                preview.innerHTML = `<p>File selected: ${file.name}</p>`;
            }
        };
        reader.readAsDataURL(file);
    }
}