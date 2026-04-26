<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Report Incident"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="form-container">
          <h2>Report a Fire Incident</h2>
          <div class="report-card">
            <form @submit.prevent="submitReport" class="report-form">
              <div class="form-group">
                <label for="title">Incident Title</label>
                <input
                  id="title"
                  v-model="formData.title"
                  type="text"
                  placeholder="Brief description of the incident"
                  @blur="validateField('title')"
                />
                <span v-if="errors.title" class="form-error">{{
                  errors.title
                }}</span>
              </div>

              <div class="form-group">
                <label for="location">Location</label>
                <input
                  id="location"
                  v-model="formData.location"
                  type="text"
                  placeholder="Street address or location name"
                  @blur="validateField('location')"
                />
                <span v-if="errors.location" class="form-error">{{
                  errors.location
                }}</span>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="latitude">Latitude</label>
                  <input
                    id="latitude"
                    v-model.number="formData.latitude"
                    type="number"
                    placeholder="14.5795"
                    step="0.0001"
                    @blur="validateField('latitude')"
                  />
                  <span v-if="errors.latitude" class="form-error">{{
                    errors.latitude
                  }}</span>
                </div>

                <div class="form-group">
                  <label for="longitude">Longitude</label>
                  <input
                    id="longitude"
                    v-model.number="formData.longitude"
                    type="number"
                    placeholder="120.9842"
                    step="0.0001"
                    @blur="validateField('longitude')"
                  />
                  <span v-if="errors.longitude" class="form-error">{{
                    errors.longitude
                  }}</span>
                </div>
              </div>

              <button
                type="button"
                class="btn-location"
                @click="getCurrentLocation"
                title="Get current location"
              >
                <MapPin size="16" />Use My Location
              </button>

              <div class="form-group">
                <label for="description">Description</label>
                <textarea
                  id="description"
                  v-model="formData.description"
                  placeholder="Detailed description of the incident"
                  rows="5"
                  @blur="validateField('description')"
                ></textarea>
                <span v-if="errors.description" class="form-error">{{
                  errors.description
                }}</span>
              </div>

              <div class="form-group">
                <label for="severity">Severity Level</label>
                <select v-model="formData.severity">
                  <option value="low">Low</option>
                  <option value="medium">Medium</option>
                  <option value="high">High</option>
                  <option value="critical">Critical</option>
                </select>
              </div>

              <div class="form-group">
                <label for="photo">Photo (Optional)</label>
                <div class="file-input-wrapper">
                  <input
                    id="photo"
                    type="file"
                    accept="image/*"
                    @change="handlePhotoUpload"
                  />
                  <span class="file-input-label">Choose photo...</span>
                </div>
                <div v-if="photoPreview" class="photo-preview">
                  <img :src="photoPreview" :alt="formData.title" />
                </div>
              </div>

              <div class="form-actions">
                <button type="submit" class="submit-btn" :disabled="loading">
                  {{ loading ? "Submitting..." : "Submit Report" }}
                </button>
                <button
                  type="button"
                  class="submit-btn cancel-btn"
                  @click="resetForm"
                >
                  Reset
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted, reactive } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { Menu, Moon, Sun, MapPin } from "lucide-vue-next";

const theme = ref("light");
const loading = ref(false);
const photoPreview = ref(null);

const formData = reactive({
  title: "",
  location: "",
  latitude: null,
  longitude: null,
  description: "",
  severity: "medium",
  photo: null,
});

const errors = reactive({
  title: "",
  location: "",
  latitude: "",
  longitude: "",
  description: "",
});

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const validateField = (fieldName) => {
  errors[fieldName] = "";

  if (fieldName === "title" && !formData.title.trim()) {
    errors.title = "Incident title is required.";
  }

  if (fieldName === "location" && !formData.location.trim()) {
    errors.location = "Location is required.";
  }

  if (fieldName === "description" && !formData.description.trim()) {
    errors.description = "Description is required.";
  }

  if (
    fieldName === "latitude" &&
    (formData.latitude === null || formData.latitude === "")
  ) {
    errors.latitude = "Latitude is required.";
  } else if (
    fieldName === "latitude" &&
    (formData.latitude < -90 || formData.latitude > 90)
  ) {
    errors.latitude = "Latitude must be between -90 and 90.";
  }

  if (
    fieldName === "longitude" &&
    (formData.longitude === null || formData.longitude === "")
  ) {
    errors.longitude = "Longitude is required.";
  } else if (
    fieldName === "longitude" &&
    (formData.longitude < -180 || formData.longitude > 180)
  ) {
    errors.longitude = "Longitude must be between -180 and 180.";
  }
};

const validateForm = () => {
  let isValid = true;

  // Validate all fields
  ["title", "location", "description", "latitude", "longitude"].forEach(
    (field) => {
      validateField(field);
      if (errors[field]) isValid = false;
    },
  );

  return isValid;
};

const getCurrentLocation = () => {
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      (position) => {
        formData.latitude = parseFloat(position.coords.latitude.toFixed(4));
        formData.longitude = parseFloat(position.coords.longitude.toFixed(4));
        console.log(
          "Location retrieved:",
          formData.latitude,
          formData.longitude,
        );
      },
      (error) => {
        alert(
          "Unable to retrieve location. Please enter manually. Error: " +
            error.message,
        );
      },
    );
  } else {
    alert("Geolocation is not supported by your browser.");
  }
};

const handlePhotoUpload = (event) => {
  const file = event.target.files?.[0];
  if (file) {
    formData.photo = file;
    const reader = new FileReader();
    reader.onload = (e) => {
      photoPreview.value = e.target?.result;
    };
    reader.readAsDataURL(file);
  }
};

const submitReport = () => {
  if (!validateForm()) {
    alert("Please fill in all required fields correctly.");
    return;
  }

  loading.value = true;
  console.log("Report submitted:", formData);

  // Simulate API call
  setTimeout(() => {
    alert("Report submitted successfully!");
    resetForm();
    loading.value = false;
  }, 1500);
};

const resetForm = () => {
  formData.title = "";
  formData.location = "";
  formData.latitude = null;
  formData.longitude = null;
  formData.description = "";
  formData.severity = "medium";
  formData.photo = null;
  photoPreview.value = null;

  Object.keys(errors).forEach((key) => {
    errors[key] = "";
  });
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.citizen-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

.page-content {
  flex: 1;
  padding: 2rem;
  background-color: var(--bg-primary);
}

.form-container {
  max-width: 600px;
  margin: 0 auto;
}

.form-container h2 {
  margin: 0 0 2rem 0;
  font-size: 1.5rem;
  color: var(--text-primary);
  font-weight: 700;
}

.report-form {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.report-card {
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 2rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.form-row {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
}

.form-group label {
  font-weight: 600;
  color: var(--text-primary);
  font-size: 0.95rem;
}

.form-group input,
.form-group select,
.form-group textarea {
  padding: 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  font-family: inherit;
  font-size: 0.95rem;
  transition: border-color 0.2s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
  outline: none;
  border-color: #ff4444;
  box-shadow: 0 0 0 2px rgba(255, 68, 68, 0.1);
}

.form-error {
  color: #d32f2f;
  font-size: 0.85rem;
  font-weight: 500;
}

.btn-location {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 6px;
  color: var(--text-primary);
  font-weight: 600;
  cursor: pointer;
  font-size: 0.9rem;
  transition: all 0.2s ease;
  align-self: flex-start;
}

.btn-location:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

.file-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.file-input-wrapper input[type="file"] {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
  cursor: pointer;
}

.file-input-label {
  padding: 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  font-size: 0.95rem;
  flex: 1;
  transition: all 0.2s ease;
}

.file-input-wrapper:hover .file-input-label {
  border-color: #ff4444;
  background-color: var(--bg-primary);
}

.photo-preview {
  margin-top: 1rem;
  border-radius: 8px;
  overflow: hidden;
  max-height: 300px;
  border: 2px solid var(--border-light);
}

.photo-preview img {
  width: 100%;
  height: auto;
  display: block;
}

.form-actions {
  display: flex;
  gap: 1rem;
}

.submit-btn {
  flex: 1;
  padding: 0.85rem 1.5rem;
  background-color: #ff4444;
  color: white;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  font-size: 1rem;
  transition: all 0.2s ease;
}

.submit-btn:hover:not(:disabled) {
  background-color: #ff2222;
  box-shadow: 0 4px 12px rgba(255, 68, 68, 0.3);
  transform: translateY(-2px);
}

.submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.cancel-btn {
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border-light);
}

.cancel-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
  transform: translateY(-2px);
}

@media (max-width: 768px) {
  .page-header-bar {
    flex-direction: row;
    gap: 0.5rem;
    padding: 1rem 1.5rem;
    flex-wrap: wrap;
  }

  .header-left {
    flex: 1;
    min-width: 100%;
  }

  .header-left h1 {
    font-size: 1.3rem;
  }

  .menu-btn {
    display: flex;
  }

  .page-content {
    padding: 1rem;
  }

  .form-container h2 {
    font-size: 1.2rem;
  }

  .report-form {
    gap: 1rem;
  }
}

@media (max-width: 480px) {
  .page-header-bar {
    padding: 0.75rem;
  }

  .header-left h1 {
    font-size: 1rem;
  }

  .menu-btn {
    padding: 0.4rem;
  }

  .page-content {
    padding: 0.75rem;
  }

  .form-container h2 {
    font-size: 1rem;
  }

  .form-group label {
    font-size: 0.9rem;
  }

  .form-group input,
  .form-group select,
  .form-group textarea {
    font-size: 0.9rem;
    padding: 0.65rem;
  }

  .submit-btn {
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
  }
}
</style>
