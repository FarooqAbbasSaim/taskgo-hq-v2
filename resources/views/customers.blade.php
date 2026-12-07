@extends('layouts.vertical', ['title' => 'Customers'])

@section('styles')
<style>
    #createCustomerModal #create_country_code {
        color: var(--bs-body-color, #111827);
        background-color: var(--bs-body-bg, #fff);
        font-size: 0.875rem;
        line-height: 1.5;
        padding: 0.5rem 1.75rem 0.5rem 0.75rem;
        -webkit-appearance: menulist;
        appearance: menulist;
    }

    /* Never show green valid state in this modal */
    #createCustomerModal .form-control.is-valid,
    #createCustomerModal .form-select.is-valid,
    #createCustomerModal.was-validated .form-control:valid,
    #createCustomerModal.was-validated .form-select:valid,
    #createCustomerForm.was-validated .form-control:valid,
    #createCustomerForm.was-validated .form-select:valid,
    #createCustomerForm.was-validated .form-control.is-valid,
    #createCustomerForm.was-validated .form-select.is-valid {
        border-color: var(--bs-border-color, #d1d5db) !important;
        background-image: none !important;
        box-shadow: none !important;
        padding-right: 0.75rem !important;
    }

    #createCustomerModal #create_country_code.is-valid,
    #createCustomerModal #createCustomerForm.was-validated #create_country_code:valid {
        padding-right: 1.75rem !important;
    }
</style>
@endsection

@section('content')
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header justify-content-between align-items-center border-dashed">
                    <h4 class="card-title mb-0">Customers Management</h4>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-success" id="openCreateCustomerModal">
                            <i class="ti ti-plus me-1"></i> Add Customer
                        </button>
                        <button class="btn btn-sm btn-light" id="refreshCustomers">
                            <i class="ti ti-refresh me-1"></i> Refresh
                        </button>
                        <button class="btn btn-sm btn-primary" id="exportCustomers">
                            <i class="ti ti-file-export me-1"></i> Export
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filter and Search -->
                    <div class="row mb-3 justify-content-between">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="ti ti-search"></i></span>
                                <input type="text" class="form-control" id="searchCustomers" placeholder="Search name, email, phone, org, PSI...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="btn-group w-100" role="group">
                                <!-- <input type="radio" class="btn-check" name="viewType" id="allView" value="" checked>
                                <label class="btn btn-outline-primary" for="allView">All</label> -->
                                
                                <input type="radio" class="btn-check" name="viewType" id="activeView" value="active" {{ ($status ?? 'active') === 'active' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary" for="activeView">Active</label>

                                <input type="radio" class="btn-check" name="viewType" id="inactiveView" value="deactive" {{ ($status ?? '') === 'inactive' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary" for="inactiveView">Inactive</label>

                                <input type="radio" class="btn-check" name="viewType" id="frozenView" value="frozen" {{ ($status ?? '') === 'frozen' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary" for="frozenView">Frozen</label>

                                <input type="radio" class="btn-check" name="viewType" id="archivedView" value="archived" {{ ($status ?? '') === 'archived' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary" for="archivedView">Archived</label>
                            </div>
                        </div>
                    </div>

                    <!-- Loading Spinner -->
                    <div id="loadingSpinner" class="text-center py-4" style="display: none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted">Loading customers...</p>
                    </div>

                    <!-- Customers Table -->
                    <div class="table-responsive" id="customersTableContainer">
                        <table class="table table-centered table-custom table-sm table-nowrap table-hover mb-0" id="customersTable">
                            <thead class="bg-light-subtle">
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Organisation</th>
                                    <th>Credits</th>
                                    <th>Plan</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th>Start Date</th>
                                    <th>Expiry Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="customersTableBody">
                                <!-- Data will be loaded here via JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- No Data Message -->
                    <div id="noDataMessage" class="text-center py-5" style="display: none;">
                        <i class="ti ti-users fs-48 text-muted mb-3"></i>
                        <h5 class="text-muted">No customers found</h5>
                        <p class="text-muted">Try adjusting your search or filter criteria.</p>
                    </div>
                </div>
                <div class="card-footer border-0">
                    <div class="align-items-center justify-content-between row text-center text-sm-start">
                        <div class="col-sm">
                            <div class="text-muted">Showing <span class="fw-semibold" id="showingCount">0</span> customers</div>
                        </div>
                        <div class="col-sm-auto mt-3 mt-sm-0">
                            <div class="pagination-container">
                                <!-- Pagination will be added here if needed -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Freeze/Unfreeze Center Modal -->
    <div class="modal fade" id="freezeModal" tabindex="-1" aria-labelledby="freezeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="freezeModalLabel">Confirm Action</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="ti ti-alert-triangle text-warning" style="font-size: 3rem;"></i>
                        </div>
                        <h3 class="mb-1" id="freezeModalTitle">Freeze Customer?</h3>
                        <p class="text-muted mb-0" id="freezeModalMessage">They won't be able to access their account.</p>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmFreezeAction">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Archive/Unarchive Center Modal -->
    <div class="modal fade" id="archiveModal" tabindex="-1" aria-labelledby="archiveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="archiveModalLabel">Confirm Action</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="ti ti-alert-triangle text-warning" style="font-size: 3rem;"></i>
                        </div>
                        <h3 class="mb-1" id="archiveModalTitle">Archive Customer?</h3>
                        <p class="text-muted mb-0" id="archiveModalMessage">They won't be able to access their account.</p>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmArchiveAction">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Upgrade/Downgrade Center Modal -->
    <div class="modal fade" id="upgradeModal" tabindex="-1" aria-labelledby="upgradeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="upgradeModalLabel">Confirm Action</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="ti ti-crown text-primary" style="font-size: 3rem;"></i>
                        </div>
                        <h3 class="mb-1" id="upgradeModalTitle">Upgrade Customer?</h3>
                        <p class="text-muted mb-0" id="upgradeModalMessage">They will get access to all the Pro features.</p>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmUpgradeAction">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Password reset confirm modal -->
    <div class="modal fade" id="passwordResetModal" tabindex="-1" aria-labelledby="passwordResetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="passwordResetModalLabel">Confirm Action</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="mb-3">
                            <i class="ti ti-key text-warning" style="font-size: 3rem;"></i>
                        </div>
                        <h3 class="mb-1" id="passwordResetModalTitle">Reset password?</h3>
                        <p class="text-muted mb-0" id="passwordResetModalMessage">A password reset email will be sent to this user.</p>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" id="confirmPasswordResetAction">
                        <span class="btn-label">Send reset email</span>
                        <span class="spinner-border spinner-border-sm d-none ms-1" role="status" aria-hidden="true" id="confirmPasswordResetSpinner"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
        <div id="successToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header bg-success text-white">
                <i class="ti ti-check-circle me-2"></i>
                <strong class="me-auto">Success</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="successToastBody">
                <!-- Success message will be inserted here -->
            </div>
        </div>

        <div id="errorToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header bg-danger text-white">
                <i class="ti ti-alert-circle me-2"></i>
                <strong class="me-auto">Error</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="errorToastBody">
                <!-- Error message will be inserted here -->
            </div>
        </div>
    </div>

    <!-- Create Customer Modal -->
    <div class="modal fade" id="createCustomerModal" tabindex="-1" aria-labelledby="createCustomerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h4 class="modal-title" id="createCustomerModalLabel">Add New Customer</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createCustomerForm" novalidate>
                    <div class="modal-body pt-2">
                        <div id="createCustomerErrors" class="alert alert-danger d-none"></div>

                        <div class="p-3 border rounded rounded-lg mb-3" style="background-color: #F7F7F7;">
                            <h6 class="fw-semibold mb-3">Superintendent Details</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="create_first_name">First Name</label>
                                    <input type="text" class="form-control" id="create_first_name" name="first_name" required maxlength="120" autocomplete="given-name">
                                    <div class="invalid-feedback">First name is required.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="create_last_name">Last Name</label>
                                    <input type="text" class="form-control" id="create_last_name" name="last_name" required maxlength="120" autocomplete="family-name">
                                    <div class="invalid-feedback">Last name is required.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="create_email">Email Address</label>
                                    <input type="email" class="form-control" id="create_email" name="email" required maxlength="255" autocomplete="email">
                                    <div class="invalid-feedback">A valid email address is required.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="create_registration_number">PSI Number</label>
                                    <input type="text" class="form-control" id="create_registration_number" name="registration_number" required maxlength="50" inputmode="numeric" pattern="[0-9]+">
                                    <div class="invalid-feedback">PSI number must contain digits only.</div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 border rounded rounded-lg mb-3" style="background-color: #F7F7F7;">
                            <h6 class="fw-semibold mb-3">Organisation Details</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="create_pharmacy_name">Name</label>
                                    <input type="text" class="form-control" id="create_pharmacy_name" name="pharmacy_name" required maxlength="255">
                                    <div class="invalid-feedback">Organisation name is required.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="create_contact">Phone</label>
                                    <div class="input-group has-validation">
                                        <select class="form-control flex-shrink-0" id="create_country_code" name="superintendent_country_code" required style="width: 6.5rem; min-width: 6.5rem; max-width: 6.5rem;" aria-label="Country code">
                                            <option value="353" selected>+353</option>
                                            <option value="44">+44</option>
                                        </select>
                                        <input type="tel" class="form-control" id="create_contact" name="superintendent_contact" required maxlength="15" inputmode="numeric" pattern="[1-9][0-9]{6,14}" placeholder="851234567" aria-label="Phone number">
                                        <div class="invalid-feedback">Enter a valid phone number (no leading 0).</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="create_pharmacy_address">Address</label>
                                    <input type="text" class="form-control" id="create_pharmacy_address" name="pharmacy_address" required maxlength="500">
                                    <div class="invalid-feedback">Address is required.</div>
                                </div>
                            </div>
                        </div>

                        <p class="text-muted small mb-0 d-flex align-items-center gap-2">
                            <i class="ti ti-info-circle flex-shrink-0 lh-1" aria-hidden="true"></i>
                            <span class="lh-sm">Account activation email will be sent to set the password.</span>
                        </p>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="submitCreateCustomer">
                            <span class="btn-label">Submit</span>
                            <span class="spinner-border spinner-border-sm d-none ms-1" role="status" aria-hidden="true" id="submitCreateCustomerSpinner"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script>
class CustomersManager {
    constructor() {
        this.customers = [];
        this.filteredCustomers = [];
        // Get initial view from route parameter or default to 'active'
        this.currentView = '{{ $status ?? "active" }}';
        this.currentCustomerId = null;
        this.pendingAction = null;
        
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadCustomers();
    }

    bindEvents() {
        // Search functionality
        document.getElementById('searchCustomers').addEventListener('input', (e) => {
            this.filterCustomers();
        });

        // Status filter radio buttons
        document.querySelectorAll('input[name="viewType"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                const selectedValue = e.target.value;
                
                if (selectedValue === 'archived') {
                    // For archived view, switch to archived endpoint
                    this.currentView = 'archived';
                    this.updateURL('archived');
                    this.loadCustomers(); // Reload from archived endpoint
                } else if (selectedValue === 'frozen') {
                    // For frozen view, switch to frozen endpoint
                    this.currentView = 'frozen';
                    this.updateURL('frozen');
                    this.loadCustomers(); // Reload from frozen endpoint
                } else if (selectedValue === 'deactive') {
                    // For inactive view, switch to inactive endpoint
                    this.currentView = 'inactive';
                    this.updateURL('inactive');
                    this.loadCustomers(); // Reload from inactive endpoint
                } else {
                    // For active view, use regular endpoint
                    this.currentView = 'active';
                    this.updateURL('active');
                    this.loadCustomers(); // Reload from regular endpoint
                }
            });
        });

        // Refresh button
        document.getElementById('refreshCustomers').addEventListener('click', () => {
            this.loadCustomers();
        });

        // Export button
        document.getElementById('exportCustomers').addEventListener('click', () => {
            this.exportCustomers();
        });

        document.getElementById('openCreateCustomerModal').addEventListener('click', () => {
            const form = document.getElementById('createCustomerForm');
            form.reset();
            this.clearCreateCustomerFieldValidation(form);
            document.getElementById('createCustomerErrors').classList.add('d-none');
            document.getElementById('createCustomerErrors').innerHTML = '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('createCustomerModal')).show();
        });

        document.getElementById('createCustomerForm').querySelectorAll('input, select').forEach((field) => {
            const clearInvalid = () => field.classList.remove('is-invalid');
            field.addEventListener('input', clearInvalid);
            field.addEventListener('change', clearInvalid);
        });

        document.getElementById('createCustomerForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.createCustomer();
        });

        document.getElementById('customersTableBody').addEventListener('click', (e) => {
            const resetLink = e.target.closest('[data-action="send-password-reset"]');
            if (!resetLink) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            const customerId = Number(resetLink.getAttribute('data-customer-id'));
            const userId = Number(resetLink.getAttribute('data-user-id'));
            const customer = this.customers.find((row) => Number(row.id) === customerId);
            const displayName = customer?.name || customer?.email || `user #${userId}`;

            this.handleSendPasswordReset(customerId, userId, displayName);
        });

        // Modal confirm buttons
        document.getElementById('confirmFreezeAction').addEventListener('click', () => {
            if (this.pendingAction) {
                this.changeCustomerStatus(this.pendingAction.customerId, this.pendingAction.newStatus);
                bootstrap.Modal.getInstance(document.getElementById('freezeModal')).hide();
                this.pendingAction = null;
            }
        });

        document.getElementById('confirmArchiveAction').addEventListener('click', () => {
            if (this.pendingAction) {
                this.changeCustomerStatus(this.pendingAction.customerId, this.pendingAction.newStatus);
                bootstrap.Modal.getInstance(document.getElementById('archiveModal')).hide();
                this.pendingAction = null;
            }
        });

        document.getElementById('confirmUpgradeAction').addEventListener('click', () => {
            if (this.pendingAction) {
                this.changeCustomerAccess(this.pendingAction.customerId, this.pendingAction.newStatus);
                bootstrap.Modal.getInstance(document.getElementById('upgradeModal')).hide();
                this.pendingAction = null;
            }
        });

        document.getElementById('confirmPasswordResetAction').addEventListener('click', () => {
            this.executeSendPasswordReset();
        });

        document.getElementById('passwordResetModal').addEventListener('hidden.bs.modal', () => {
            this.pendingPasswordReset = null;
            this.setPasswordResetLoading(false);
        });

        // Handle modal cancel (when user clicks outside or presses escape)
        document.getElementById('upgradeModal').addEventListener('hidden.bs.modal', () => {
            if (this.pendingAction && this.pendingAction.action) {
                // Revert the toggle if the user cancelled the modal
                this.revertToggle(this.pendingAction.customerId);
                this.pendingAction = null;
            }
        });

    }

    async loadCustomers() {
        this.showLoading(true);
        
        try {
            let endpoint = '/api/customers';
            if (this.currentView === 'archived') {
                endpoint = '/api/customers/archived';
            } else if (this.currentView === 'frozen') {
                endpoint = '/api/customers/frozen';
            } else if (this.currentView === 'inactive') {
                endpoint = '/api/customers/inactive';
            }
            
            const response = await fetch(endpoint);
            const data = await response.json();
            
            if (data.success) {
                this.customers = data.data;
                this.filterCustomers();
            } else {
                this.showError('Failed to load customers: ' + data.message);
            }
        } catch (error) {
            console.error('Error loading customers:', error);
            this.showError('Failed to load customers. Please try again.');
        } finally {
            this.showLoading(false);
        }
    }

    filterCustomers() {
        const searchTerm = document.getElementById('searchCustomers').value.toLowerCase();
        
        this.filteredCustomers = this.customers.filter(customer => {
            const matchesSearch = !searchTerm || 
                customer.name.toLowerCase().includes(searchTerm) ||
                customer.email.toLowerCase().includes(searchTerm) ||
                customer.phone?.toLowerCase().includes(searchTerm) ||
                customer.pharmacy_name?.toLowerCase().includes(searchTerm) ||
                String(customer.registration_number || '').toLowerCase().includes(searchTerm) ||
                String(customer.id).includes(searchTerm);
            
            // Since we're using separate endpoints for each status, no need for additional status filtering
            return matchesSearch;
        });
        
        this.renderCustomers();
        
        // Initialize popovers
        this.initializePopovers();
    }
    
    updateTableHeaders() {
        const thead = document.querySelector('#customersTable thead tr');
        
        if (this.currentView === 'inactive') {
            // For inactive view, show only specific columns
            thead.innerHTML = `
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Organisation</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Actions</th>
            `;
        } else {
            // For other views, show all columns
            thead.innerHTML = `
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Organisation</th>
                <th>Credits</th>
                <th>Plan</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Start Date</th>
                <th>Expiry Date</th>
                <th>Actions</th>
            `;
        }
    }
    
    initializePopovers() {
        // Initialize all popovers
        const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl);
        });
    }

    renderCustomers() {
        const tbody = document.getElementById('customersTableBody');
        const noDataMessage = document.getElementById('noDataMessage');
        const showingCount = document.getElementById('showingCount');
        
        if (this.filteredCustomers.length === 0) {
            tbody.innerHTML = '';
            noDataMessage.style.display = 'block';
            showingCount.textContent = '0';
            return;
        }
        
        noDataMessage.style.display = 'none';
        showingCount.textContent = this.filteredCustomers.length;
        
        // Update table headers based on current view
        this.updateTableHeaders();
        
        tbody.innerHTML = this.filteredCustomers.map(customer => `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="avatar-sm bg-primary-subtle rounded-circle me-2 d-flex align-items-center justify-content-center">
                            <span class="text-primary fw-semibold">${customer.name.charAt(0).toUpperCase()}</span>
                        </div>
                        <div>
                            <h6 class="mt-2 mb-0">
                                <a href="/admin/customers/${customer.id}" class="text-decoration-none text-body">
                                    ${customer.name}
                                </a>
                            </h6>
                            <h6 class="text-muted">${customer.registration_number || customer.id}</h6>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="d-flex align-items-center gap-1">
                        <span class="text-body">${customer.email}</span>
                        ${customer.email_verified ? 
                            '<i class="ti ti-check-circle text-success" data-bs-toggle="popover" data-bs-trigger="hover" data-bs-content="Email Verified" tabindex="0" style="cursor: pointer;"></i>' : 
                            '<i class="ti ti-alert-circle text-warning" data-bs-toggle="popover" data-bs-trigger="hover" data-bs-content="Email is not verified yet" tabindex="0" style="cursor: pointer;"></i>'
                        }
                    </span>
                </td>
                <td>${customer.phone || 'N/A'}</td>
                <td>${customer.pharmacy_name || 'N/A'}</td>
                ${this.currentView !== 'inactive' ? `<td class="credits-column">
                    <span class="d-flex align-items-center gap-1">
                        ${this.formatCredits(customer.credits)}
                        <i class="ti ti-info-circle text-muted" 
                           data-bs-toggle="popover" 
                           data-bs-trigger="hover" 
                           data-bs-content="OpenAI cost: <strong>$${this.formatCredits(customer.openai_cost)}/request</strong><br>SMS cost: <strong>$${this.formatCredits(customer.sms_cost)}/sms</strong>"
                           data-bs-html="true"
                           tabindex="0"
                           style="cursor: pointer;">
                        </i>
                    </span>
                </td>` : ''}
                ${this.currentView !== 'inactive' ? `<td class="plan-column">
                    <div class="d-flex flex-column mb-1">
                        <span class="badge ${customer.subscription_status === 'active' ? 'bg-success text-white' : 'bg-primary text-white'}">
                        ${customer.subscription_status === 'active' ? 'Pro' : 'Free'}
                        </span>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input status-toggle" type="checkbox" id="statusToggle${customer.id}" 
                            data-customer-id="${customer.id}" 
                            data-customer-name="${JSON.stringify(customer.name).slice(1, -1)}" 
                            ${customer.subscription_status === 'active' ? 'checked' : ''}
                            ${this.shouldDisableSubscriptionToggle(customer) ? 'disabled' : ''}
                            onchange="customersManager.handleSubscriptionToggle(${customer.id}, this.checked, this.getAttribute('data-customer-name'))">
                        <label class="form-check-label" for="statusToggle${customer.id}"></label>
                    </div>
                </td>` : ''}
                <td>
                    <span class="badge ${customer.status === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}">
                        ${customer.status === 'active' ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    ${customer.last_login ? this.formatDateTime(customer.last_login) : 'Never'}
                </td>
                ${this.currentView !== 'inactive' ? `<td class="start-date-column">${customer.start_date ? new Date(customer.start_date).toLocaleDateString() : 'N/A'}</td>` : ''}
                ${this.currentView !== 'inactive' ? `<td class="expiry-date-column">${customer.expiry_date ? new Date(customer.expiry_date).toLocaleDateString() : 'N/A'}</td>` : ''}
                <td>
                    <div class="dropdown">
                        <button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ti ti-dots-vertical fs-5"></i>
                        </button>
                        <ul class="dropdown-menu">
                            ${this.getActionButtons(customer)}
                        </ul>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    // Update URL to reflect current view
    updateURL(status) {
        const baseUrl = '/admin/customers';
        let newUrl;
        
        if (status === 'active') {
            newUrl = baseUrl;
        } else {
            newUrl = `${baseUrl}/${status}`;
        }
        
        // Update URL without page reload
        window.history.pushState({}, '', newUrl);
    }

    // Check if subscription toggle should be disabled
    shouldDisableSubscriptionToggle(customer) {
        // Disable toggle for inactive, frozen, and archived users
        return customer.status === 'deactive' || customer.status === 'freeze' || this.currentView === 'archived';
    }

    // Get action buttons based on current view and customer status
    getActionButtons(customer) {
        let menuItems = '';

        if (this.currentView === 'inactive' && !customer.email_verified) {
            menuItems += `
                <li><a class="dropdown-item" href="#" onclick="customersManager.handleResendActivation(${customer.id}, ${JSON.stringify(customer.name)}); return false;">
                    <i class="ti ti-mail-forward me-2"></i>Resend activation link
                </a></li>
                <li><hr class="dropdown-divider"></li>
            `;
        }
        
        // If viewing archived customers, only show unarchive option
        if (this.currentView === 'archived') {
            return `
                <li><a class="dropdown-item" href="#" onclick="customersManager.handleArchiveAction(${customer.id}, '${customer.status}', '${customer.name}')">
                    <i class="ti ti-undo me-2"></i>Unarchive
                </a></li>
            `;
        }
        
        // Freeze/Unfreeze option
        if (customer.status === 'freeze') {
            menuItems += `
                <li><a class="dropdown-item" href="#" onclick="customersManager.handleFreezeAction(${customer.id}, '${customer.status}', '${customer.name}')">
                    <i class="ti ti-lock-open me-2"></i>Unfreeze
                </a></li>
            `;
        } else {
            menuItems += `
                <li><a class="dropdown-item" href="#" onclick="customersManager.handleFreezeAction(${customer.id}, '${customer.status}', '${customer.name}')">
                    <i class="ti ti-lock me-2"></i>Freeze
                </a></li>
            `;
        }
        
        // Archive option (only for non-archived customers)
        if (customer.status !== 'deactive') {
            menuItems += `
                <li><a class="dropdown-item" href="#" onclick="customersManager.handleArchiveAction(${customer.id}, '${customer.status}', '${customer.name}')">
                    <i class="ti ti-ban me-2"></i>Archive
                </a></li>
            `;
        }
        
        // Credit options (only for active customers)
        if (customer.status === 'active') {
            // Show Add Credits only when credits are zero
            if (customer.credits === 0) {
                menuItems += `
                    <li><a class="dropdown-item" href="#" onclick="customersManager.handleAddCredits(${customer.id})">
                        <i class="ti ti-plus me-2"></i>Add Credits
                    </a></li>
                `;
            } else {
                // Show Update Credits when credits exist
                menuItems += `
                    <li><a class="dropdown-item" href="#" onclick="customersManager.handleUpdateCredits(${customer.id}, ${customer.credits}, ${customer.sms_cost}, ${customer.openai_cost})">
                        <i class="ti ti-edit me-2"></i>Update Credits
                    </a></li>
                `;
            }
        }
        
        // Copy Rx Link option (for all customers)
        menuItems += `
            <li><a class="dropdown-item" href="#" onclick="customersManager.copyRxLink('${customer.registration_number || customer.id}')">
                <i class="ti ti-link me-2"></i>Copy Rx Link
            </a></li>
        `;

        if (customer.email) {
            menuItems += `
                <li><a class="dropdown-item" href="#" data-action="send-password-reset" data-customer-id="${customer.id}" data-user-id="${customer.id}">
                    <i class="ti ti-key me-2"></i>Reset password
                </a></li>
            `;
        }
        
        return menuItems;
    }

    async handleResendActivation(customerId, customerName) {
        if (!confirm(`Resend activation email to ${customerName}?`)) {
            return;
        }

        try {
            const response = await fetch(`/api/customers/${customerId}/resend-activation`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
            });

            const data = await response.json();

            if (response.ok && data.success) {
                this.showSuccess(data.message || 'Activation email resent.');
                return;
            }

            this.showError(data.message || 'Failed to resend activation email.');
        } catch (error) {
            console.error('Error resending activation email:', error);
            this.showError('Failed to resend activation email. Please try again.');
        }
    }

    handleSendPasswordReset(customerId, userId, displayName = null) {
        const label = displayName || `user #${userId}`;
        this.pendingPasswordReset = { customerId, userId, displayName: label };

        document.getElementById('passwordResetModalTitle').innerHTML =
            `Reset password for <strong>${this.escapeHtml(label)}</strong>?`;
        document.getElementById('passwordResetModalMessage').textContent =
            'A password reset email will be sent to this user.';
        this.setPasswordResetLoading(false);

        bootstrap.Modal.getOrCreateInstance(document.getElementById('passwordResetModal')).show();
    }

    async executeSendPasswordReset() {
        if (!this.pendingPasswordReset) {
            return;
        }

        const { customerId, userId } = this.pendingPasswordReset;
        this.setPasswordResetLoading(true);

        try {
            const response = await fetch(`/api/customers/${customerId}/users/${userId}/send-password-reset`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
            });

            const data = await response.json().catch(() => ({}));

            if (response.ok && data.success) {
                bootstrap.Modal.getInstance(document.getElementById('passwordResetModal'))?.hide();
                this.pendingPasswordReset = null;
                this.showSuccess(data.message || 'Password reset email sent.');
                return;
            }

            this.showError(data.message || `Failed to send password reset email (${response.status}).`);
        } catch (error) {
            console.error('Error sending password reset email:', error);
            this.showError('Failed to send password reset email. Please try again.');
        } finally {
            this.setPasswordResetLoading(false);
        }
    }

    setPasswordResetLoading(isLoading) {
        const button = document.getElementById('confirmPasswordResetAction');
        const spinner = document.getElementById('confirmPasswordResetSpinner');
        if (!button || !spinner) {
            return;
        }
        button.disabled = isLoading;
        spinner.classList.toggle('d-none', !isLoading);
    }

    escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Handle freeze/unfreeze button click
    handleFreezeAction(customerId, currentStatus, customerName) {
        const action = currentStatus === 'freeze' ? 'unfreeze' : 'freeze';
        const newStatus = currentStatus === 'freeze' ? 'active' : 'freeze';
        
        // Store the action data for the modal
        this.pendingAction = {
            customerId: customerId,
            newStatus: newStatus,
            action: action
        };
        
        // Update modal content
        if (action === 'freeze') {
            document.getElementById('freezeModalTitle').innerHTML = `Freeze <strong>${customerName}</strong>?`;
            document.getElementById('freezeModalMessage').textContent = `They won't be able to access their account.`;
        } else {
            document.getElementById('freezeModalTitle').innerHTML = `Unfreeze <strong>${customerName}</strong>?`;
            document.getElementById('freezeModalMessage').textContent = `They will be able to access their account again.`;
        }
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('freezeModal'));
        modal.show();
    }

    // Handle archive/unarchive button click
    handleArchiveAction(customerId, currentStatus, customerName) {
        const action = currentStatus === 'deactive' ? 'unarchive' : 'archive';
        const newStatus = currentStatus === 'deactive' ? 'active' : 'deactive';
        
        // Store the action data for the modal
        this.pendingAction = {
            customerId: customerId,
            newStatus: newStatus,
            action: action
        };
        
        // Update modal content
        if (action === 'archive') {
            document.getElementById('archiveModalTitle').innerHTML = `Archive <strong>${customerName}</strong>?`;
            document.getElementById('archiveModalMessage').textContent = `They won't be able to access their account.`;
        } else {
            document.getElementById('archiveModalTitle').innerHTML = `Unarchive <strong>${customerName}</strong>?`;
            document.getElementById('archiveModalMessage').textContent = `They will be able to access their account again.`;
        }
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('archiveModal'));
        modal.show();
    }

    // Handle add credits button click
    handleAddCredits(customerId) {
        Swal.fire({
            title: 'Credits',
            html: `
                <div class="container">
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="total_credit" class="form-label text-left d-block">Add Credits</label>
                            <input id="total_credit" type="number" class="form-control" placeholder="Enter total credits">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="openai_cost" class="form-label text-left d-block">OpenAI Cost Per Request</label>
                            <input id="openai_cost" type="number" class="form-control" placeholder="Enter OpenAI cost">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="sms_cost" class="form-label text-left d-block">SMS Cost Per Request</label>
                            <input id="sms_cost" type="number" class="form-control" placeholder="Enter SMS cost">
                        </div>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Submit',
            preConfirm: () => {
                const totalCredit = document.getElementById('total_credit').value;
                const openaiCost = document.getElementById('openai_cost').value;
                const smsCost = document.getElementById('sms_cost').value;

                if (!totalCredit || !openaiCost || !smsCost) {
                    Swal.showValidationMessage('All fields are required');
                    return false;
                }

                return {
                    totalCredit,
                    openaiCost,
                    smsCost
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                this.addCreditsToCustomer(customerId, result.value);
            }
        });
    }

    // Handle update credits button click
    handleUpdateCredits(customerId, currentCredits, smsCost, openaiCost) {
        Swal.fire({
            title: 'Update Credit',
            html: `
                <div class="container">
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="total_credit" class="form-label text-left d-block">Credit</label>
                            <input id="total_credit" type="number" class="form-control" placeholder="Enter total credit" value="${currentCredits}">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="openai_cost" class="form-label text-left d-block">OpenAI Cost Per Request</label>
                            <input id="openai_cost" type="number" class="form-control" placeholder="Enter OpenAI API cost" value="${openaiCost}">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="sms_cost" class="form-label text-left d-block">SMS Cost Per Request</label>
                            <input id="sms_cost" type="number" class="form-control" placeholder="Enter SMS API cost" value="${smsCost}">
                        </div>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Submit',
            preConfirm: () => {
                const totalCredit = document.getElementById('total_credit').value;
                const openaiCost = document.getElementById('openai_cost').value;
                const smsCost = document.getElementById('sms_cost').value;

                if (!totalCredit || !openaiCost || !smsCost) {
                    Swal.showValidationMessage('All fields are required and must be valid numbers');
                    return false;
                }

                return {
                    totalCredit,
                    openaiCost,
                    smsCost
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                this.updateCreditsForCustomer(customerId, result.value);
            }
        });
    }

    // Handle subscription toggle
    handleSubscriptionToggle(customerId, isActive, customerName) {
        const $toggle = document.getElementById(`statusToggle${customerId}`);
        
        // Check if toggle is disabled
        if ($toggle.disabled) {
            // Revert the toggle if it's disabled
            $toggle.checked = !$toggle.checked;
            this.showError('Cannot change subscription status for inactive, frozen, or archived users.');
            return;
        }
        
        const newStatus = isActive ? 'active' : 'trial';
        
        // Determine if this is an upgrade or downgrade
        const isUpgrade = isActive; // true when giving access, false when removing
        
        // Store the action data for the modal
        this.pendingAction = {
            customerId: customerId,
            newStatus: newStatus,
            action: isUpgrade ? 'upgrade' : 'downgrade',
            customerName: customerName,
            isUpgrade: isUpgrade
        };
        
        // Update modal content
        if (isUpgrade) {
            document.getElementById('upgradeModalTitle').innerHTML = `Upgrade <strong>${customerName}</strong>?`;
            document.getElementById('upgradeModalMessage').textContent = 'They will get access to all the Pro features.';
            document.querySelector('#upgradeModal .ti-crown').className = 'ti ti-crown text-primary';
        } else {
            document.getElementById('upgradeModalTitle').innerHTML = `Remove Pro Access from <strong>${customerName}</strong>?`;
            document.getElementById('upgradeModalMessage').textContent = 'They will lose access to Pro features and be moved to Free plan.';
            document.querySelector('#upgradeModal .ti-crown').className = 'ti ti-crown text-warning';
        }
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('upgradeModal'));
        modal.show();
    }

    async changeCustomerAccess(customerId, newStatus) {
        try {
            const response = await fetch('/api/customer-permissions/access-change', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    customer_id: customerId,
                    status: newStatus
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                const action = newStatus === 'active' ? 'given full access' : 'removed full access';
                this.showSuccess(`The customer has been ${action}.`);
                this.loadCustomers();
            } else {
                this.showError('There was an error changing the access.');
                // Revert the toggle if there was an error
                this.revertToggle(customerId);
            }
        } catch (error) {
            console.error('Error changing customer access:', error);
            this.showError('There was an error changing the access.');
            // Revert the toggle if there was an error
            this.revertToggle(customerId);
        }
    }

    // Helper method to revert toggle state
    revertToggle(customerId) {
        const $toggle = document.getElementById(`statusToggle${customerId}`);
        if ($toggle) {
            $toggle.checked = !$toggle.checked;
        }
    }

    async changeCustomerStatus(customerId, newStatus) {
        try {
            const response = await fetch('/api/customers/change-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    customer_id: customerId,
                    status: newStatus
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showSuccess('Customer status updated successfully');
                this.loadCustomers(); // Reload data
            } else {
                this.showError('Failed to update customer status: ' + data.message);
            }
        } catch (error) {
            console.error('Error updating customer status:', error);
            this.showError('Failed to update customer status. Please try again.');
        }
    }

    async addCreditsToCustomer(customerId, creditData) {
        try {
            const response = await fetch(`/api/customers/add-package/${customerId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    total_credit: creditData.totalCredit,
                    openai_cost: creditData.openaiCost,
                    sms_cost: creditData.smsCost
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showSuccess('The package plan has been updated successfully.');
                this.loadCustomers();
            } else {
                this.showError(data.message || 'There was an error updating the package plan.');
            }
        } catch (error) {
            console.error('Error adding credits:', error);
            this.showError('There was an error updating the package plan.');
        }
    }

    async updateCreditsForCustomer(customerId, creditData) {
        try {
            const response = await fetch(`/api/customers/update-package/${customerId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    total_credit: creditData.totalCredit,
                    openai_cost: creditData.openaiCost,
                    sms_cost: creditData.smsCost
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showSuccess('The package plan has been updated successfully.');
                this.loadCustomers();
            } else {
                this.showError(data.message || 'There was an error updating the package plan.');
            }
        } catch (error) {
            console.error('Error updating credits:', error);
            this.showError('There was an error updating the package plan.');
        }
    }

    async changeSubscriptionStatus(customerId, newStatus) {
        try {
            const response = await fetch('/api/customers/change-subscription-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    customer_id: customerId,
                    status: newStatus
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showSuccess(`The customer has been ${newStatus === 'active' ? 'given full access' : 'removed full access'}.`);
                this.loadCustomers();
            } else {
                this.showError('There was an error changing the access.');
            }
        } catch (error) {
            console.error('Error updating subscription status:', error);
            this.showError('There was an error changing the access.');
        }
    }

    clearCreateCustomerFieldValidation(form) {
        form.classList.remove('was-validated');
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    }

    setCreateCustomerFieldInvalid(form, selector, isInvalid) {
        const field = form.querySelector(selector);
        if (!field) {
            return;
        }
        field.classList.toggle('is-invalid', isInvalid);
    }

    validateCreateCustomerForm(form) {
        this.clearCreateCustomerFieldValidation(form);

        const firstName = form.querySelector('#create_first_name').value.trim();
        const lastName = form.querySelector('#create_last_name').value.trim();
        const email = form.querySelector('#create_email').value.trim();
        const psi = form.querySelector('#create_registration_number').value.trim();
        const phone = form.querySelector('#create_contact').value.trim().replace(/\s+/g, '');

        let valid = true;

        if (!firstName) {
            this.setCreateCustomerFieldInvalid(form, '#create_first_name', true);
            valid = false;
        }
        if (!lastName) {
            this.setCreateCustomerFieldInvalid(form, '#create_last_name', true);
            valid = false;
        }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            this.setCreateCustomerFieldInvalid(form, '#create_email', true);
            valid = false;
        }
        if (!psi || !/^[0-9]+$/.test(psi)) {
            this.setCreateCustomerFieldInvalid(form, '#create_registration_number', true);
            valid = false;
        }
        if (!phone || !/^[1-9][0-9]{6,14}$/.test(phone)) {
            this.setCreateCustomerFieldInvalid(form, '#create_contact', true);
            valid = false;
        }

        return valid;
    }

    buildCreateCustomerPayload(form) {
        const firstName = form.querySelector('#create_first_name').value.trim();
        const lastName = form.querySelector('#create_last_name').value.trim();
        const phone = form.querySelector('#create_contact').value.trim().replace(/\s+/g, '');

        return {
            name: `${firstName} ${lastName}`.replace(/\s+/g, ' ').trim(),
            email: form.querySelector('#create_email').value.trim().toLowerCase(),
            pharmacy_name: form.querySelector('#create_pharmacy_name').value.trim(),
            pharmacy_address: form.querySelector('#create_pharmacy_address').value.trim(),
            registration_number: form.querySelector('#create_registration_number').value.trim(),
            superintendent_country_code: form.querySelector('#create_country_code').value,
            superintendent_contact: phone,
        };
    }

    setCreateCustomerSubmitLoading(isLoading) {
        const submitBtn = document.getElementById('submitCreateCustomer');
        const spinner = document.getElementById('submitCreateCustomerSpinner');
        const label = submitBtn.querySelector('.btn-label');

        submitBtn.disabled = isLoading;
        if (spinner) {
            spinner.classList.toggle('d-none', !isLoading);
        }
        if (label) {
            label.textContent = isLoading ? 'Submitting...' : 'Submit';
        }
    }

    async createCustomer() {
        const form = document.getElementById('createCustomerForm');
        const errorBox = document.getElementById('createCustomerErrors');

        errorBox.classList.add('d-none');
        errorBox.innerHTML = '';

        if (!this.validateCreateCustomerForm(form)) {
            return;
        }

        const payload = this.buildCreateCustomerPayload(form);
        this.setCreateCustomerSubmitLoading(true);

        try {
            const response = await fetch('/api/customers', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                let message = data.message || 'Failed to create customer.';
                if (data.errors) {
                    const details = Object.values(data.errors).flat().join('<br>');
                    const normalizedMessage = String(message || '').trim();
                    const normalizedDetails = String(details || '').trim();
                    if (normalizedDetails && normalizedDetails !== normalizedMessage) {
                        message = normalizedDetails;
                    }
                }
                errorBox.innerHTML = message;
                errorBox.classList.remove('d-none');
                return;
            }

            bootstrap.Modal.getInstance(document.getElementById('createCustomerModal')).hide();
            this.showSuccess(data.message || 'Customer created and activation email sent.');
            this.currentView = 'inactive';
            this.updateURL('inactive');
            document.getElementById('inactiveView').checked = true;
            await this.loadCustomers();
        } catch (error) {
            console.error('Error creating customer:', error);
            errorBox.textContent = 'There was an error creating the customer.';
            errorBox.classList.remove('d-none');
        } finally {
            this.setCreateCustomerSubmitLoading(false);
        }
    }

    exportCustomers() {
        // Implement CSV export
        const csvContent = this.generateCSV();
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `customers_${new Date().toISOString().split('T')[0]}.csv`;
        a.click();
        window.URL.revokeObjectURL(url);
    }

    generateCSV() {
        let headers, rows;
        
        if (this.currentView === 'inactive') {
            // For inactive customers, exclude credits, plan, start date, and expiry date
            headers = ['Name', 'Email', 'Phone', 'Organisation', 'Status', 'Last Login'];
            rows = this.filteredCustomers.map(customer => [
                customer.name,
                customer.email,
                customer.phone || '',
                customer.pharmacy_name || '',
                customer.status,
                customer.last_login ? this.formatDateTime(customer.last_login) : ''
            ]);
        } else {
            // For other views, include all columns
            headers = ['Name', 'Email', 'Phone', 'Organisation', 'Credits', 'Plan', 'Status', 'Last Login', 'Start Date', 'Expiry Date'];
            rows = this.filteredCustomers.map(customer => [
                customer.name,
                customer.email,
                customer.phone || '',
                customer.pharmacy_name || '',
                this.formatCredits(customer.credits),
                customer.subscription_status === 'active' ? 'Pro' : 'Trial',
                customer.status,
                customer.last_login ? this.formatDateTime(customer.last_login) : '',
                customer.start_date ? this.formatDateTime(customer.start_date) : '',
                customer.expiry_date ? this.formatDateTime(customer.expiry_date) : ''
            ]);
        }
        
        return [headers, ...rows].map(row => row.map(field => `"${field}"`).join(',')).join('\n');
    }

    showLoading(show) {
        document.getElementById('loadingSpinner').style.display = show ? 'block' : 'none';
        document.getElementById('customersTableContainer').style.display = show ? 'none' : 'block';
    }

    showSuccess(message) {
        const toastBody = document.getElementById('successToastBody');
        const toast = document.getElementById('successToast');
        
        toastBody.textContent = message;
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
    }

    showError(message) {
        const toastBody = document.getElementById('errorToastBody');
        const toast = document.getElementById('errorToast');
        
        toastBody.textContent = message;
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
    }

    formatCredits(value) {
        const amount = Number(value);
        if (!Number.isFinite(amount)) {
            return '0.00';
        }
        return amount.toFixed(2);
    }

    formatDateTime(dateString) {
        const date = new Date(dateString);
        const day = date.getDate();
        const month = date.toLocaleDateString('en-US', { month: 'long' });
        const year = date.getFullYear();
        const hour = date.getHours();
        const minute = date.getMinutes().toString().padStart(2, '0');
        const ampm = hour >= 12 ? 'pm' : 'am';
        const displayHour = hour % 12 || 12;
        
        return `${day} ${month} ${year}, ${displayHour}:${minute} ${ampm}`;
    }

    // Copy Rx Link functionality
    copyRxLink(registrationNumber) {
        const rxLink = `{{ env('APP_URL') }}/?reg_no=${registrationNumber}`;
        
        // Copy to clipboard
        navigator.clipboard.writeText(rxLink).then(() => {
            // Show success toast
            this.showSuccess('Rx link copied successfully.');
        }).catch(err => {
            console.error('Failed to copy: ', err);
            this.showError('Failed to copy Rx link.');
        });
    }

    // Show success toast
    showSuccess(message) {
        const toastBody = document.getElementById('successToastBody');
        const toast = document.getElementById('successToast');
        
        if (toastBody && toast) {
            toastBody.textContent = message;
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();
        }
    }
}

// Initialize the customers manager when the page loads
let customersManager;
document.addEventListener('DOMContentLoaded', function() {
    customersManager = new CustomersManager();
});
</script>
@endsection
