document.addEventListener("DOMContentLoaded", () => {
    adminModule.init();
});

const adminModule = {
    csrfToken: "",

    init() {
        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
        this.csrfToken = metaCsrf ? metaCsrf.getAttribute("content") : "";

        this.setupTabs();
        this.loadUsers();
        this.loadClasses();
        this.loadEquipment();
    },

    setupTabs() {
        document.querySelectorAll(".tab-btn").forEach(btn => {
            btn.addEventListener("click", () => {
                document.querySelectorAll(".tab-btn, .tab-content").forEach(el => el.classList.remove("active"));
                btn.classList.add("active");
                document.getElementById(btn.dataset.target).classList.add("active");
            });
        });
    },

    // USER MANAGEMENT
    usersData: [], 

    async loadUsers() {
        const res = await fetch("../api/api_admin.php?action=list_users");
        const data = await res.json();
        this.usersData = data.users; 

        const tbody = document.querySelector("#table-users-list tbody");
        tbody.innerHTML = "";

        data.users.forEach(u => {
            let roleBadge = '';
            if (u.is_admin > 0) {
                roleBadge = '<span class="tag tag-hiit">Admin</span>';
            } else if (u.trainer_id > 0) {
                roleBadge = '<span class="tag tag-spinning">Trainer</span>';
            } else {
                roleBadge = '<span class="tag tag-yoga">Member</span>';
            }

            const isActive = parseInt(u.is_active) !== 0;
            const statusBadge = isActive 
                ? '<span class="tag tag-yoga" style="background-color: #2e7d32; color: white;">Active</span>' 
                : '<span class="tag tag-suspended" style="background-color: #6c757d; color: white;">Suspended</span>';

            const actionButton = isActive
                ? `<button class="btn btn-ghost btn-sm" style="color:var(--error-color)" onclick="adminModule.toggleUserStatus(${u.UserId})">Deactivate</button>`
                : `<button class="btn btn-ghost btn-sm" style="color:green" onclick="adminModule.toggleUserStatus(${u.UserId})">Activate</button>`;

            const editButton = `<button class="btn btn-ghost btn-sm" onclick="adminModule.openUserModal(${u.UserId})">Edit</button>`;

            tbody.innerHTML += `
                <tr>
                    <td>${u.UserId}</td>
                    <td>${u.FirstName} ${u.LastName}</td>
                    <td>${u.Email}</td>
                    <td>${u.Username || '-'}</td>
                    <td>${roleBadge} ${statusBadge}</td>
                    <td>
                        ${editButton}
                        ${actionButton}
                    </td>
                </tr>
            `;
        });
    },

    openUserModal(userId = null) {
        const modal = document.getElementById("modal-user");
        document.getElementById("form-user").reset();

        if (userId) {
            // EDITION MODE
            const user = this.usersData.find(u => u.UserId == userId);
            document.getElementById("user-modal-title").innerText = "Edit User Account";
            document.getElementById("input-user-id").value = user.UserId;
            document.getElementById("input-user-first").value = user.FirstName;
            document.getElementById("input-user-last").value = user.LastName;
            document.getElementById("input-user-email").value = user.Email;
            document.getElementById("input-user-username").value = user.Username || "";
            document.getElementById("input-user-password").required = false;
            
            if (user.is_admin > 0) {
                document.getElementById("input-user-admin").checked = true;
            } else if (user.trainer_id > 0) {
                document.getElementById("input-user-trainer").checked = true;
            } else {
                document.getElementById("input-user-member").checked = true;
            }

        } else {
            // CREATION MODE
            document.getElementById("user-modal-title").innerText = "Create New User";
            document.getElementById("input-user-id").value = "";
            document.getElementById("input-user-password").required = true;
            document.getElementById("input-user-member").checked = true; 
        }
        modal.classList.add("active");
    },

    async saveUser(e) {
        e.preventDefault();
        const formData = new FormData(document.getElementById("form-user"));

        const res = await fetch("../api/api_admin.php?action=save_user", {
            method: "POST",
            headers: { "X-CSRF-Token": this.csrfToken },
            body: formData
        });

        const data = await res.json();
        
        if (res.ok && data.success) {
            this.closeModals();
            this.loadUsers();
        } else {
            alert(data.error || "Error occured saving the user.");
        }
    },

    async elevateUser() {
        const emailInput = document.getElementById("search-user-email");
        if (!emailInput.value.trim()) return;

        const formData = new FormData();
        formData.append("email", emailInput.value);

        const res = await fetch("../api/api_admin.php?action=elevate_user", {
            method: "POST",
            headers: { "X-CSRF-Token": this.csrfToken },
            body: formData
        });
        const data = await res.json();
        alert(data.message);
        if (data.success) {
            emailInput.value = "";
            this.loadUsers();
        }
    },

    async toggleUserStatus(id) {
        if (!confirm("Are you sure you want to change the access status of this account?")) return;

        const formData = new FormData();
        formData.append("user_id", id);

        const res = await fetch("../api/api_admin.php?action=toggle_user_status", {
            method: "POST",
            headers: { "X-CSRF-Token": this.csrfToken }, 
            body: formData  
        });

        if (res.ok) {
            this.loadUsers(); 
        } else {
            const data = await res.json();
            alert(data.message || "Error occurred processing the operation.");
        }
    },

    // CLASS MANAGEMENT
    async loadClasses() {
        const res = await fetch("../api/api_admin.php?action=list_classes");
        const data = await res.json();
        const tbody = document.querySelector("#table-classes-list tbody");
        tbody.innerHTML = "";

        data.classes.forEach(c => {
            tbody.innerHTML += `
                <tr>
                    <td>${c.id}</td>
                    <td><strong>${c.name}</strong></td>
                    <td><span class="tag tag-${c.category.toLowerCase()}">${c.category}</span></td>
                    <td>${c.day} @ ${c.time_start}-${c.time_end} (${c.location})</td>
                    <td>${c.trainer_name || '<em style="color:gray">Unassigned</em>'}</td>
                    <td>${c.enrolled} / ${c.capacity}</td>
                    <td>
                        <button class="btn btn-ghost btn-sm" onclick='adminModule.openClassModal(${JSON.stringify(c)})'>Edit</button>
                        <button class="btn btn-cancel btn-sm" onclick="adminModule.deleteClass(${c.id})">Delete</button>
                    </td>
                </tr>
            `;
        });
    },

    openClassModal: function(classData = null) {
        const modal = document.getElementById('modal-class');
        const form = document.getElementById('form-class');
        const title = document.getElementById('class-modal-title');

        form.reset(); 

        if (classData) {
            title.textContent = 'Edit Class';
            document.getElementById('input-class-id').value = classData.id;
            document.getElementById('input-class-name').value = classData.name;
            
            const categoryRadio = document.querySelector(`input[name="category"][value="${classData.category}"]`);
            if (categoryRadio) categoryRadio.checked = true;

            document.getElementById('input-class-day').value = classData.day;
            document.getElementById('input-class-capacity').value = classData.capacity;
            document.getElementById('input-class-start').value = classData.time_start;
            document.getElementById('input-class-end').value = classData.time_end;
            document.getElementById('input-class-location').value = classData.location;
            document.getElementById('input-class-trainer').value = classData.trainer_id || '';
        } else {
            title.textContent = 'Create Class';
            document.getElementById('input-class-id').value = '';
            document.getElementById('cat-yoga').checked = true; 
        }

        modal.classList.add('active'); 
        modal.setAttribute('aria-hidden', 'false');
    },

    async saveClass(e) {
        e.preventDefault();
        const form = document.getElementById("form-class");
        const formData = new FormData(form);

        await fetch("../api/api_admin.php?action=save_class", {
            method: "POST",
            headers: { "X-CSRF-Token": this.csrfToken },
            body: formData
        });

        this.closeModals();
        this.loadClasses();
    },

    async deleteClass(id) {
        if (!confirm("Are you absolutely sure you want to remove this class entry? All schedule logs will be affected.")) return;
        const formData = new FormData();
        formData.append("class_id", id);

        await fetch("../api/api_admin.php?action=delete_class", {
            method: "POST",
            headers: { "X-CSRF-Token": this.csrfToken },
            body: formData
        });
        this.loadClasses();
    },

    // EQUIPMENT MANAGEMENT
    async loadEquipment() {
        const res = await fetch("../api/api_admin.php?action=list_equipment");
        const data = await res.json();
        const tbody = document.querySelector("#table-equipment-list tbody");
        tbody.innerHTML = "";

        data.equipment.forEach(eq => {
            const statusTag = eq.status === 'available' ? '<span class="tag tag-yoga">Available</span>' : '<span class="tag tag-hiit">Maintenance</span>';
            tbody.innerHTML += `
                <tr>
                    <td>${eq.id}</td>
                    <td>${eq.name}</td>
                    <td>${statusTag}</td>
                    <td>
                        <button class="btn btn-ghost btn-sm" onclick='adminModule.openEquipmentModal(${JSON.stringify(eq)})'>Status</button>
                        <button class="btn btn-cancel btn-sm" onclick="adminModule.deleteEquipment(${eq.id})">Remove</button>
                    </td>
                </tr>
            `;
        });
    },

    openEquipmentModal: function(eqData = null) {
    const modal = document.getElementById('modal-equipment');
    const form = document.getElementById('form-equipment');

    form.reset();

    if (eqData) {
        document.getElementById('input-eq-id').value = eqData.id;
        document.getElementById('input-eq-name').value = eqData.name;
        
        const statusRadio = document.querySelector(`input[name="status"][value="${eqData.status}"]`);
        if (statusRadio) statusRadio.checked = true;
        
    } else {
        document.getElementById('input-eq-id').value = '';
        document.getElementById('input-eq-avail').checked = true;
    }

    modal.classList.add('active'); 
    modal.setAttribute('aria-hidden', 'false');
},

    async saveEquipment(e) {
        e.preventDefault();
        const formData = new FormData(document.getElementById("form-equipment"));

        await fetch("../api/api_admin.php?action=save_equipment", {
            method: "POST",
            headers: { "X-CSRF-Token": this.csrfToken },
            body: formData
        });
        this.closeModals();
        this.loadEquipment();
    },

    async deleteEquipment(id) {
        if (!confirm("Remove item from grid mapping database?")) return;
        const formData = new FormData();
        formData.append("eq_id", id);

        await fetch("../api/api_admin.php?action=delete_equipment", {
            method: "POST",
            headers: { "X-CSRF-Token": this.csrfToken },
            body: formData
        });
        this.loadEquipment();
    },

    closeModals() {
        document.querySelectorAll(".admin-modal").forEach(m => m.classList.remove("active"));
    }
};