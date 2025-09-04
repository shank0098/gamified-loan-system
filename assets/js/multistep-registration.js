/**
 * Multi-Step Registration JavaScript
 * Handles form validation, permissions, and AJAX submissions
 */

class MultiStepRegistration {
    constructor() {
        this.form = document.getElementById('registrationForm');
        this.loadingDiv = document.getElementById('loading');
        this.init();
    }
    
    init() {
        // Add form submission handler
        if (this.form) {
            this.form.addEventListener('submit', (e) => this.handleSubmit(e));
        }
        
        // Add real-time validation
        this.addValidationListeners();
        
        // Initialize permission handlers
        this.initPermissionHandlers();
        
        // Check if permissions are already granted
        this.checkExistingPermissions();
    }
    
    addValidationListeners() {
        // Mobile number validation
        const mobileInput = document.getElementById('mobile_number');
        if (mobileInput) {
            mobileInput.addEventListener('input', () => this.validateMobile());
            mobileInput.addEventListener('blur', () => this.validateMobile());
        }
        
        // Email validation
        const emailInput = document.getElementById('email');
        if (emailInput) {
            emailInput.addEventListener('input', () => this.validateEmail());
            emailInput.addEventListener('blur', () => this.validateEmail());
        }
    }
    
    validateMobile() {
        const mobileInput = document.getElementById('mobile_number');
        const errorDiv = document.getElementById('mobile_number_error');
        const mobile = mobileInput.value.trim();
        
        if (!mobile) {
            this.showFieldError('mobile_number', 'Mobile number is required');
            return false;
        }
        
        if (!/^[6-9]\d{9}$/.test(mobile)) {
            this.showFieldError('mobile_number', 'Please enter a valid 10-digit mobile number');
            return false;
        }
        
        this.clearFieldError('mobile_number');
        return true;
    }
    
    validateEmail() {
        const emailInput = document.getElementById('email');
        const email = emailInput.value.trim();
        
        if (!email) {
            this.showFieldError('email', 'Email is required');
            return false;
        }
        
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            this.showFieldError('email', 'Please enter a valid email address');
            return false;
        }
        
        this.clearFieldError('email');
        return true;
    }
    
    showFieldError(fieldName, message) {
        const field = document.getElementById(fieldName);
        const errorDiv = document.getElementById(fieldName + '_error');
        
        if (field) {
            field.parentElement.classList.add('error');
        }
        
        if (errorDiv) {
            errorDiv.textContent = message;
        }
    }
    
    clearFieldError(fieldName) {
        const field = document.getElementById(fieldName);
        const errorDiv = document.getElementById(fieldName + '_error');
        
        if (field) {
            field.parentElement.classList.remove('error');
        }
        
        if (errorDiv) {
            errorDiv.textContent = '';
        }
    }
    
    initPermissionHandlers() {
        // Location permission handler
        const locationBtn = document.getElementById('requestLocation');
        if (locationBtn) {
            locationBtn.addEventListener('click', () => this.requestLocationPermission());
        }
        
        // Contacts permission handler
        const contactsBtn = document.getElementById('requestContacts');
        if (contactsBtn) {
            contactsBtn.addEventListener('click', () => this.requestContactsPermission());
        }
    }
    
    checkExistingPermissions() {
        // Check if location is already captured
        const locationLat = document.getElementById('location_lat');
        const locationLng = document.getElementById('location_lng');
        
        if (locationLat && locationLng && locationLat.value && locationLng.value) {
            this.showLocationSuccess();
        }
        
        // Check if contacts are already captured
        const contactsData = document.getElementById('contacts_data');
        if (contactsData && contactsData.value) {
            this.showContactsSuccess();
        }
    }
    
    async requestLocationPermission() {
        const statusDiv = document.getElementById('locationStatus');
        const locationBtn = document.getElementById('requestLocation');
        
        try {
            locationBtn.disabled = true;
            locationBtn.textContent = 'Requesting Permission...';
            
            if (!navigator.geolocation) {
                throw new Error('Geolocation is not supported by this browser');
            }
            
            statusDiv.innerHTML = '<p style="color: #667eea;">📍 Requesting location permission...</p>';
            
            const position = await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(
                    resolve,
                    reject,
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            });
            
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            // Store coordinates
            document.getElementById('location_lat').value = lat;
            document.getElementById('location_lng').value = lng;
            
            this.showLocationSuccess();
            this.clearFieldError('location');
            
        } catch (error) {
            console.error('Location error:', error);
            let errorMessage = 'Location permission denied or unavailable';
            
            if (error.code === 1) {
                errorMessage = 'Location permission denied. Please allow location access and try again.';
            } else if (error.code === 2) {
                errorMessage = 'Location unavailable. Please check your GPS settings.';
            } else if (error.code === 3) {
                errorMessage = 'Location request timed out. Please try again.';
            }
            
            statusDiv.innerHTML = `<p style="color: #ff6b6b;">❌ ${errorMessage}</p>`;
            this.showFieldError('location', errorMessage);
            
            locationBtn.disabled = false;
            locationBtn.textContent = 'Grant Location Permission';
        }
    }
    
    showLocationSuccess() {
        const statusDiv = document.getElementById('locationStatus');
        const locationBtn = document.getElementById('requestLocation');
        
        statusDiv.innerHTML = '<p style="color: #4ecdc4;">✅ Location permission granted successfully!</p>';
        
        if (locationBtn) {
            locationBtn.style.display = 'none';
        }
    }
    
    async requestContactsPermission() {
        const statusDiv = document.getElementById('contactsStatus');
        const contactsBtn = document.getElementById('requestContacts');
        
        try {
            contactsBtn.disabled = true;
            contactsBtn.textContent = 'Requesting Permission...';
            
            statusDiv.innerHTML = '<p style="color: #667eea;">📱 Requesting contacts permission...</p>';
            
            // Note: Contacts API is limited and may not work in all browsers
            // This is a simplified implementation
            if ('contacts' in navigator && 'ContactsManager' in window) {
                const contacts = await navigator.contacts.select(['name', 'tel'], {
                    multiple: true
                });
                
                // Store contacts data (limit to first 10 for privacy)
                const limitedContacts = contacts.slice(0, 10).map(contact => ({
                    name: contact.name?.[0] || 'Unknown',
                    phone: contact.tel?.[0] || ''
                }));
                
                document.getElementById('contacts_data').value = JSON.stringify(limitedContacts);
                this.showContactsSuccess();
                this.clearFieldError('contacts');
                
            } else {
                // Fallback: Simulate contacts permission for demo
                // In a real app, you might use a different approach
                const simulatedContacts = [
                    { name: 'Contact 1', phone: '9876543210' },
                    { name: 'Contact 2', phone: '8765432109' }
                ];
                
                document.getElementById('contacts_data').value = JSON.stringify(simulatedContacts);
                this.showContactsSuccess();
                this.clearFieldError('contacts');
            }
            
        } catch (error) {
            console.error('Contacts error:', error);
            let errorMessage = 'Contacts permission denied or unavailable';
            
            if (error.name === 'NotAllowedError') {
                errorMessage = 'Contacts permission denied. Please allow contacts access and try again.';
            }
            
            statusDiv.innerHTML = `<p style="color: #ff6b6b;">❌ ${errorMessage}</p>`;
            this.showFieldError('contacts', errorMessage);
            
            contactsBtn.disabled = false;
            contactsBtn.textContent = 'Grant Contacts Permission';
        }
    }
    
    showContactsSuccess() {
        const statusDiv = document.getElementById('contactsStatus');
        const contactsBtn = document.getElementById('requestContacts');
        
        statusDiv.innerHTML = '<p style="color: #4ecdc4;">✅ Contacts permission granted successfully!</p>';
        
        if (contactsBtn) {
            contactsBtn.style.display = 'none';
        }
    }
    
    async handleSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(this.form);
        const step = parseInt(formData.get('step'));
        
        // Validate current step
        if (!this.validateCurrentStep(step)) {
            return;
        }
        
        // Show loading
        this.showLoading();
        
        try {
            // Add AJAX flag
            formData.append('ajax', '1');
            
            const response = await fetch('register_multistep.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                if (result.next_step) {
                    // Move to next step
                    window.location.href = `register_multistep.php?step=${result.next_step}`;
                } else {
                    // Registration completed
                    this.showSuccess(result.message);
                    
                    // Redirect to success page
                    if (result.redirect_url) {
                        setTimeout(() => {
                            window.location.href = result.redirect_url;
                        }, 2000);
                    } else {
                        // Fallback redirect
                        setTimeout(() => {
                            window.location.href = 'login.php';
                        }, 3000);
                    }
                }
            } else {
                this.showErrors(result.errors);
            }
            
        } catch (error) {
            console.error('Submission error:', error);
            this.showError('An error occurred. Please try again.');
        } finally {
            this.hideLoading();
        }
    }
    
    validateCurrentStep(step) {
        switch (step) {
            case 1:
                return this.validateMobile() && this.validateEmail();
            case 2:
                return this.validateStep2();
            case 3:
                return this.validateStep3();
            case 4:
                return this.validateStep4();
            case 5:
                return this.validateStep5();
            case 6:
                return this.validateStep6();
            case 7:
                return this.validateStep7();
            default:
                return true;
        }
    }
    
    validateStep2() {
        const fullName = document.getElementById('full_name').value.trim();
        const gender = document.getElementById('gender').value;
        const cityId = document.getElementById('city_id').value;
        
        let valid = true;
        
        if (!fullName) {
            this.showFieldError('full_name', 'Full name is required');
            valid = false;
        } else if (fullName.length < 2) {
            this.showFieldError('full_name', 'Full name must be at least 2 characters');
            valid = false;
        } else {
            this.clearFieldError('full_name');
        }
        
        if (!gender) {
            this.showFieldError('gender', 'Gender is required');
            valid = false;
        } else {
            this.clearFieldError('gender');
        }
        
        if (!cityId) {
            this.showFieldError('city_id', 'City is required');
            valid = false;
        } else {
            this.clearFieldError('city_id');
        }
        
        return valid;
    }
    
    validateStep3() {
        const locationLat = document.getElementById('location_lat').value;
        const locationLng = document.getElementById('location_lng').value;
        
        if (!locationLat || !locationLng) {
            this.showFieldError('location', 'Location permission is required to continue');
            return false;
        }
        
        this.clearFieldError('location');
        return true;
    }
    
    validateStep4() {
        const contactsData = document.getElementById('contacts_data').value;
        
        if (!contactsData) {
            this.showFieldError('contacts', 'Contacts permission is required to complete registration');
            return false;
        }
        
        this.clearFieldError('contacts');
        return true;
    }
    
    validateStep5() {
        const aadhaarFile = document.getElementById('aadhaar_document').files[0];
        
        if (!aadhaarFile) {
            this.showFieldError('aadhaar_document', 'Aadhaar document is required');
            return false;
        }
        
        if (!this.validateFileSize(aadhaarFile, 5)) {
            this.showFieldError('aadhaar_document', 'File size must be less than 5MB');
            return false;
        }
        
        if (!this.validateFileType(aadhaarFile, ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'])) {
            this.showFieldError('aadhaar_document', 'Only JPG, PNG, and PDF files are allowed');
            return false;
        }
        
        this.clearFieldError('aadhaar_document');
        return true;
    }
    
    validateStep6() {
        const panFile = document.getElementById('pan_document').files[0];
        const salaryFile = document.getElementById('salary_slip_document').files[0];
        let valid = true;
        
        if (!panFile) {
            this.showFieldError('pan_document', 'PAN card document is required');
            valid = false;
        } else {
            if (!this.validateFileSize(panFile, 5)) {
                this.showFieldError('pan_document', 'File size must be less than 5MB');
                valid = false;
            } else if (!this.validateFileType(panFile, ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'])) {
                this.showFieldError('pan_document', 'Only JPG, PNG, and PDF files are allowed');
                valid = false;
            } else {
                this.clearFieldError('pan_document');
            }
        }
        
        if (!salaryFile) {
            this.showFieldError('salary_slip_document', 'Salary slip document is required');
            valid = false;
        } else {
            if (!this.validateFileSize(salaryFile, 5)) {
                this.showFieldError('salary_slip_document', 'File size must be less than 5MB');
                valid = false;
            } else if (!this.validateFileType(salaryFile, ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'])) {
                this.showFieldError('salary_slip_document', 'Only JPG, PNG, and PDF files are allowed');
                valid = false;
            } else {
                this.clearFieldError('salary_slip_document');
            }
        }
        
        return valid;
    }
    
    validateStep7() {
        const selfieFile = document.getElementById('selfie_document').files[0];
        
        if (!selfieFile) {
            this.showFieldError('selfie_document', 'Selfie with Aadhaar is required');
            return false;
        }
        
        if (!this.validateFileSize(selfieFile, 3)) {
            this.showFieldError('selfie_document', 'Image size must be less than 3MB');
            return false;
        }
        
        if (!this.validateFileType(selfieFile, ['image/jpeg', 'image/jpg', 'image/png'])) {
            this.showFieldError('selfie_document', 'Only JPG and PNG images are allowed');
            return false;
        }
        
        this.clearFieldError('selfie_document');
        return true;
    }
    
    validateFileSize(file, maxSizeMB) {
        const maxSize = maxSizeMB * 1024 * 1024; // Convert MB to bytes
        return file.size <= maxSize;
    }
    
    validateFileType(file, allowedTypes) {
        return allowedTypes.includes(file.type);
    }
    
    showLoading() {
        if (this.loadingDiv) {
            this.loadingDiv.style.display = 'block';
        }
        
        const submitBtn = document.getElementById('nextBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';
        }
    }
    
    hideLoading() {
        if (this.loadingDiv) {
            this.loadingDiv.style.display = 'none';
        }
        
        const submitBtn = document.getElementById('nextBtn');
        if (submitBtn) {
            submitBtn.disabled = false;
            const step = parseInt(document.querySelector('input[name="step"]').value);
            submitBtn.textContent = step == 7 ? 'Complete Registration' : 'Next →';
        }
    }
    
    showErrors(errors) {
        // Clear any existing general errors
        this.clearGeneralError();
        
        // Display field-specific errors
        for (const [field, message] of Object.entries(errors)) {
            this.showFieldError(field, message);
        }
        
        // If no field-specific errors but errors exist, show as general error
        if (Object.keys(errors).length > 0 && !document.querySelector('.error')) {
            const errorMessages = Object.values(errors).join('<br>');
            this.showGeneralError(errorMessages);
        }
    }
    
    showError(message) {
        this.showGeneralError(message);
    }
    
    showGeneralError(message) {
        // Clear existing errors
        this.clearGeneralError();
        
        // Create error container
        const errorContainer = document.createElement('div');
        errorContainer.className = 'error-container';
        errorContainer.style.cssText = 'background: #ffebee; border: 1px solid #f44336; padding: 15px; margin: 15px 0; border-radius: 8px; color: #c62828;';
        
        // Add error icon and message
        errorContainer.innerHTML = `
            <div style="display: flex; align-items: center;">
                <span style="font-size: 20px; margin-right: 10px;">⚠️</span>
                <div>
                    <strong>Registration Error:</strong><br>
                    ${message}
                </div>
            </div>
        `;
        
        // Insert at the top of the form
        this.form.insertBefore(errorContainer, this.form.firstChild);
        
        // Auto-scroll to error
        errorContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    clearGeneralError() {
        const existingError = document.querySelector('.error-container');
        if (existingError) {
            existingError.remove();
        }
        
        // Also clear old-style errors
        const oldError = document.querySelector('.error');
        if (oldError && !oldError.classList.contains('error-message')) {
            oldError.remove();
        }
    }
    
    showSuccess(message) {
        // Create or update success div
        let successDiv = document.querySelector('.success');
        if (!successDiv) {
            successDiv = document.createElement('div');
            successDiv.className = 'success';
            this.form.insertBefore(successDiv, this.form.firstChild);
        }
        successDiv.innerHTML = message;
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new MultiStepRegistration();
});

// Prevent back button issues
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        window.location.reload();
    }
});