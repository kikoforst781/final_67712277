<template>
  <div>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
      <div class="container-fluid">
        <a class="navbar-brand" href="#">
          <i class="bi bi-people-fill"></i> Employee Management System
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <a class="nav-link" :class="{ active: currentView === 'table' }" 
                 href="#" @click.prevent="changeView('table')">
                <i class="bi bi-table"></i> Employee Table
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" :class="{ active: currentView === 'cards' }" 
                 href="#" @click.prevent="changeView('cards')">
                <i class="bi bi-grid-3x3-gap-fill"></i> Show Employee
              </a>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
      <!-- Loading -->
      <div v-if="loading" class="text-center">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
      </div>

      <!-- Table View -->
      <div v-if="!loading && currentView === 'table'">
        <div class="card">
          <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-table"></i> Employee List</h5>
            <button class="btn btn-light btn-sm" @click="openAddModal">
              <i class="bi bi-plus-circle"></i> Add+
            </button>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-striped table-hover">
                <thead class="table-dark">
                  <tr>
                    <th>Image</th>
                    <th>Employee ID</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Address</th>
                    <th>Phone</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="employees.length === 0">
                    <td colspan="7" class="text-center">ไม่มีข้อมูลพนักงาน</td>
                  </tr>
                  <tr v-for="emp in employees" :key="emp.emp_id">
                    <td>
                      <img :src="getImageUrl(emp.image)" 
                           class="table-image" 
                           :alt="emp.first_name"
                           @error="handleImageError">
                    </td>
                    <td>{{ emp.emp_id }}</td>
                    <td>{{ emp.first_name }}</td>
                    <td>{{ emp.last_name }}</td>
                    <td>{{ emp.address }}</td>
                    <td>{{ emp.phone }}</td>
                    <td>
                      <button class="btn btn-warning btn-sm me-1" @click="openEditModal(emp)">
                        <i class="bi bi-pencil"></i> Edit
                      </button>
                      <button class="btn btn-danger btn-sm" @click="openDeleteConfirm(emp.emp_id)">
                        <i class="bi bi-trash"></i> Delete
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Cards View -->
      <div v-if="!loading && currentView === 'cards'">
        <h3 class="mb-4 text-center">Employee Directory</h3>
        <div v-if="employees.length === 0" class="alert alert-info text-center">
          ไม่มีข้อมูลพนักงาน
        </div>
        <div class="row">
          <div v-for="emp in employees" :key="emp.emp_id" class="col-12 col-md-6 col-lg-4 mb-4">
            <div class="card h-100">
              <img :src="getImageUrl(emp.image)" 
                   class="card-img-top employee-image" 
                   :alt="emp.first_name"
                   @error="handleImageError">
              <div class="card-body">
                <h5 class="card-title">{{ emp.first_name }} {{ emp.last_name }}</h5>
                <p class="card-text">
                  <strong><i class="bi bi-person-badge"></i> ID:</strong> {{ emp.emp_id }}<br>
                  <strong><i class="bi bi-geo-alt"></i> Address:</strong> {{ emp.address || 'ไม่ระบุ' }}<br>
                  <strong><i class="bi bi-telephone"></i> Phone:</strong> {{ emp.phone || 'ไม่ระบุ' }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Modal -->
    <div v-if="showModal" class="modal d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">
              <i class="bi" :class="modalMode === 'add' ? 'bi-plus-circle' : 'bi-pencil'"></i>
              {{ modalMode === 'add' ? 'Add New Employee' : 'Edit Employee' }}
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="closeModal"></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="submitForm">
              <!-- Preview รูปภาพ -->
              <div class="mb-3 text-center" v-if="previewImage || currentEmployee.image">
                <img :src="previewImage || getImageUrl(currentEmployee.image)" 
                     class="img-thumbnail" 
                     style="max-width: 200px; max-height: 200px; object-fit: cover;"
                     alt="Preview">
              </div>
              
              <!-- เลือกรูปภาพ -->
              <div class="mb-3">
                <label class="form-label">
                  <i class="bi bi-image"></i> รูปภาพ
                </label>
                <input type="file" 
                       class="form-control" 
                       @change="handleFileSelect"
                       accept="image/jpeg,image/jpg,image/png,image/gif">
                <small class="text-muted">รองรับไฟล์: JPG, JPEG, PNG, GIF (ขนาดไม่เกิน 5MB)</small>
              </div>
              
              <div class="mb-3">
                <label class="form-label">First Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" v-model="currentEmployee.first_name" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Last Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" v-model="currentEmployee.last_name" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Address</label>
                <textarea class="form-control" rows="3" v-model="currentEmployee.address"></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label">Phone</label>
                <input type="text" class="form-control" v-model="currentEmployee.phone" 
                       placeholder="0812345678">
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="closeModal">
              <i class="bi bi-x-circle"></i> Cancel
            </button>
            <button type="button" class="btn btn-primary" @click="submitForm">
              <i class="bi bi-check-circle"></i> {{ modalMode === 'add' ? 'Add' : 'Update' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteConfirm" class="modal d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-danger text-white">
            <h5 class="modal-title">
              <i class="bi bi-exclamation-triangle"></i> Confirm Delete
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="closeDeleteConfirm"></button>
          </div>
          <div class="modal-body">
            <p class="mb-0">Are you sure you want to delete this employee?</p>
            <p class="text-muted small">This action cannot be undone.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="closeDeleteConfirm">
              <i class="bi bi-x-circle"></i> Cancel
            </button>
            <button type="button" class="btn btn-danger" @click="deleteEmployee">
              <i class="bi bi-trash"></i> Yes, Delete
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'HomeView',
  data() {
    return {
      employees: [],
      currentView: 'table',
      showModal: false,
      modalMode: 'add',
      showDeleteConfirm: false,
      loading: false,
      currentEmployee: {
        emp_id: '',
        first_name: '',
        last_name: '',
        address: '',
        phone: '',
        image: 'default-avatar.png'
      },
      selectedFile: null,
      previewImage: null,
      deleteEmployeeId: null,
      apiUrl: 'http://localhost:8081/final_67712277/api/employees.php'
    }
  },
  mounted() {
    this.loadEmployees();
  },
  methods: {
    // โหลดข้อมูลพนักงานทั้งหมด
    async loadEmployees() {
      this.loading = true;
      console.log('Loading employees from:', this.apiUrl);
      try {
        const response = await fetch(this.apiUrl);
        console.log('Response status:', response.status);
        
        if (response.ok) {
          const data = await response.json();
          console.log('Employees loaded:', data);
          this.employees = data;
          
          if (this.employees.length === 0) {
            console.warn('No employees found in database');
          }
        } else {
          const errorText = await response.text();
          console.error('Failed to load employees:', errorText);
          alert('ไม่สามารถโหลดข้อมูลพนักงานได้\nStatus: ' + response.status);
        }
      } catch (error) {
        console.error('Error loading employees:', error);
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API:\n' + error.message + '\n\nกรุณาตรวจสอบ:\n1. XAMPP เปิด Apache และ MySQL อยู่หรือไม่\n2. ไฟล์ api/employees.php อยู่ใน htdocs หรือไม่\n3. ฐานข้อมูล profile_db มีข้อมูลหรือไม่');
      } finally {
        this.loading = false;
      }
    },

    // เปลี่ยนหน้าจอ
    changeView(view) {
      this.currentView = view;
    },

    // เปิด Modal สำหรับเพิ่มพนักงาน
    openAddModal() {
      this.modalMode = 'add';
      this.currentEmployee = {
        emp_id: '',
        first_name: '',
        last_name: '',
        address: '',
        phone: '',
        image: 'http://localhost:8081/final_67712277/api/uploads'
      };
      this.selectedFile = null;
      this.previewImage = null;
      this.showModal = true;
    },

    // เปิด Modal สำหรับแก้ไขพนักงาน
    openEditModal(employee) {
      this.modalMode = 'edit';
      this.currentEmployee = { ...employee };
      this.selectedFile = null;
      this.previewImage = null;
      this.showModal = true;
    },

    // ปิด Modal
    closeModal() {
      this.showModal = false;
      this.selectedFile = null;
      this.previewImage = null;
    },

    // จัดการเมื่อเลือกไฟล์
    handleFileSelect(event) {
      const file = event.target.files[0];
      if (file) {
        // ตรวจสอบขนาดไฟล์ (ไม่เกิน 5MB)
        if (file.size > 5 * 1024 * 1024) {
          alert('ขนาดไฟล์ต้องไม่เกิน 5MB');
          event.target.value = '';
          return;
        }
        
        // ตรวจสอบประเภทไฟล์
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(file.type)) {
          alert('รองรับเฉพาะไฟล์ JPG, JPEG, PNG, GIF เท่านั้น');
          event.target.value = '';
          return;
        }
        
        this.selectedFile = file;
        
        // แสดง preview
        const reader = new FileReader();
        reader.onload = (e) => {
          this.previewImage = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    },

    // เพิ่มพนักงาน
    async addEmployee() {
      if (!this.currentEmployee.first_name || !this.currentEmployee.last_name) {
        alert('กรุณากรอกชื่อและนามสกุล');
        return;
      }

      try {
        let response;
        
        // ถ้ามีการเลือกไฟล์รูป ใช้ FormData
        if (this.selectedFile) {
          const formData = new FormData();
          formData.append('image', this.selectedFile);
          formData.append('first_name', this.currentEmployee.first_name);
          formData.append('last_name', this.currentEmployee.last_name);
          formData.append('address', this.currentEmployee.address || '');
          formData.append('phone', this.currentEmployee.phone || '');
          
          response = await fetch(this.apiUrl, {
            method: 'POST',
            body: formData
          });
        } else {
          // ถ้าไม่มีรูป ใช้ JSON
          response = await fetch(this.apiUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(this.currentEmployee)
          });
        }

        const result = await response.json();

        if (response.ok) {
          alert('เพิ่มพนักงานสำเร็จ');
          this.closeModal();
          this.loadEmployees();
        } else {
          alert('เกิดข้อผิดพลาด: ' + result.message);
        }
      } catch (error) {
        console.error('Error adding employee:', error);
        alert('เกิดข้อผิดพลาดในการเพิ่มพนักงาน: ' + error.message);
      }
    },

    // แก้ไขพนักงาน
    async updateEmployee() {
      if (!this.currentEmployee.first_name || !this.currentEmployee.last_name) {
        alert('กรุณากรอกชื่อและนามสกุล');
        return;
      }

      try {
        let response;
        
        // ถ้ามีการเลือกไฟล์รูปใหม่ ใช้ FormData
        if (this.selectedFile) {
          const formData = new FormData();
          formData.append('image', this.selectedFile);
          formData.append('emp_id', this.currentEmployee.emp_id);
          formData.append('first_name', this.currentEmployee.first_name);
          formData.append('last_name', this.currentEmployee.last_name);
          formData.append('address', this.currentEmployee.address || '');
          formData.append('phone', this.currentEmployee.phone || '');
          formData.append('old_image', this.currentEmployee.image || '');
          
          response = await fetch(this.apiUrl, {
            method: 'POST', // ใช้ POST เพราะ FormData ไม่รองรับ PUT
            headers: {
              'X-HTTP-Method-Override': 'PUT'
            },
            body: formData
          });
        } else {
          // ถ้าไม่มีรูปใหม่ ใช้ JSON
          response = await fetch(this.apiUrl, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(this.currentEmployee)
          });
        }

        const result = await response.json();

        if (response.ok) {
          alert('แก้ไขข้อมูลสำเร็จ');
          this.closeModal();
          this.loadEmployees();
        } else {
          alert('เกิดข้อผิดพลาด: ' + result.message);
        }
      } catch (error) {
        console.error('Error updating employee:', error);
        alert('เกิดข้อผิดพลาดในการแก้ไขข้อมูล: ' + error.message);
      }
    },

    // เปิด Confirm Delete
    openDeleteConfirm(empId) {
      this.deleteEmployeeId = empId;
      this.showDeleteConfirm = true;
    },

    // ปิด Confirm Delete
    closeDeleteConfirm() {
      this.showDeleteConfirm = false;
      this.deleteEmployeeId = null;
    },

    // ลบพนักงาน
    async deleteEmployee() {
      try {
        const response = await fetch(this.apiUrl, {
          method: 'DELETE',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ emp_id: this.deleteEmployeeId })
        });

        const result = await response.json();

        if (response.ok) {
          alert('ลบพนักงานสำเร็จ');
          this.closeDeleteConfirm();
          this.loadEmployees();
        } else {
          alert('เกิดข้อผิดพลาด: ' + result.message);
        }
      } catch (error) {
        console.error('Error deleting employee:', error);
        alert('เกิดข้อผิดพลาดในการลบพนักงาน: ' + error.message);
      }
    },

    // ส่งฟอร์ม
    submitForm() {
      if (this.modalMode === 'add') {
        this.addEmployee();
      } else {
        this.updateEmployee();
      }
    },

    // Get image URL
    getImageUrl(image) {
      if (!image) {
        return 'http://localhost:8081/final_67712277/api/uploads';
      }
      // ลบ uploads/ ออกถ้ามี เพราะเราจะใส่ path เต็มเอง
      const imageName = image.replace('uploads/', '');
      return `http://localhost:8081/final_67712277/api/uploads/${imageName}`;
    },

    // Handle image error
    handleImageError(event) {
      event.target.src = 'http://localhost:8081/final_67712277/api/uploads';
    }
  }
}
</script>

<style scoped>
.employee-image {
  width: 100%;
  height: 200px;
  object-fit: cover;
  border-radius: 8px 8px 0 0;
}

.table-image {
  width: 60px;
  height: 60px;
  object-fit: cover;
  border-radius: 5px;
  border: 2px solid #dee2e6;
}

.card {
  border: none;
  border-radius: 8px;
  overflow: hidden;
}

.card-header {
  border-radius: 8px 8px 0 0;
}

.modal-content {
  border-radius: 10px;
  overflow: hidden;
}

.btn {
  border-radius: 5px;
}

.navbar-brand {
  font-weight: 600;
}
</style>