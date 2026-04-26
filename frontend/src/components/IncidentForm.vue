<template>
  <form @submit.prevent="submitForm" class="incident-form">
    <div class="form-group">
      <label for="title">Incident Title</label>
      <input
        id="title"
        v-model="form.title"
        type="text"
        placeholder="Brief description of the incident"
        @blur="validateField('title')"
      />
      <span v-if="errors.title" class="form-error">{{ errors.title }}</span>
    </div>

    <div class="form-group">
      <label for="location">Location</label>
      <input
        id="location"
        v-model="form.location"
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
          v-model.number="form.latitude"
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
          v-model.number="form.longitude"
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
      class="btn btn-secondary btn-sm"
      @click="getCurrentLocation"
      title="Get current location"
    >
      <MapPin size="16" class="icon-btn" />Use My Location
    </button>

    <div class="form-group">
      <label for="description">Description</label>
      <textarea
        id="description"
        v-model="form.description"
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
      <select v-model="form.severity">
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
        <img :src="photoPreview" :alt="form.title" />
      </div>
    </div>

    <div class="form-actions">
      <button
        type="submit"
        class="btn btn-primary btn-block"
        :disabled="loading"
      >
        {{ loading ? "Submitting..." : "Submit Report" }}
      </button>
      <button
        type="button"
        class="btn btn-outline btn-block"
        @click="$emit('cancel')"
      >
        Cancel
      </button>
    </div>
  </form>
</template>

<script setup>
import { ref, reactive } from "vue";
import { MapPin, Upload } from "lucide-vue-next";
import { validateIncidentForm } from "../utils/validators";
import { getCurrentLocation as getLocation } from "../utils/helpers";
import { IncidentService } from "../services/incidents";

const props = defineProps({
  incident: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(["submit", "cancel", "success"]);

const form = reactive({
  title: props.incident?.title || "",
  location: props.incident?.location || "",
  latitude: props.incident?.latitude || null,
  longitude: props.incident?.longitude || null,
  description: props.incident?.description || "",
  severity: props.incident?.severity || "medium",
  photo: null,
});

const errors = reactive({});
const loading = ref(false);
const photoPreview = ref(props.incident?.photo || null);

const validateField = (field) => {
  const result = validateIncidentForm(form);
  if (result.errors[field]) {
    errors[field] = result.errors[field];
  } else {
    errors[field] = null;
  }
};

const handlePhotoUpload = (event) => {
  const file = event.target.files?.[0];
  if (file) {
    form.photo = file;
    const reader = new FileReader();
    reader.onload = (e) => {
      photoPreview.value = e.target.result;
    };
    reader.readAsDataURL(file);
  }
};

const getCurrentLocation = async () => {
  try {
    const location = await getLocation();
    form.latitude = location.latitude;
    form.longitude = location.longitude;
  } catch (error) {
    alert("Unable to get location: " + error.message);
  }
};

const submitForm = async () => {
  const validation = validateIncidentForm(form);

  if (!validation.isValid) {
    Object.assign(errors, validation.errors);
    return;
  }

  loading.value = true;

  try {
    const formData = new FormData();
    formData.append("title", form.title);
    formData.append("location", form.location);
    formData.append("latitude", form.latitude);
    formData.append("longitude", form.longitude);
    formData.append("description", form.description);
    formData.append("severity", form.severity);

    if (form.photo instanceof File) {
      formData.append("photo", form.photo);
    }

    let result;
    if (props.incident) {
      result = await IncidentService.updateIncident(
        props.incident.id,
        formData,
      );
    } else {
      result = await IncidentService.createIncident(formData);
    }

    emit("success", result);
  } catch (error) {
    alert("Error submitting report: " + error.message);
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.incident-form {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.file-input-wrapper {
  position: relative;
  display: block;
}

.file-input-wrapper input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}

.file-input-label {
  display: block;
  padding: 0.7rem 1rem;
  background-color: var(--bg-secondary);
  border: 2px solid var(--border-color);
  border-radius: var(--radius-md);
  cursor: pointer;
  text-align: center;
  font-weight: 500;
  transition: all 0.2s ease;
  color: var(--text-secondary);
}

.file-input-wrapper input:focus ~ .file-input-label {
  border-color: var(--primary-color);
  background-color: var(--bg-tertiary);
}

.file-input-wrapper:hover .file-input-label {
  border-color: var(--primary-color);
}

.photo-preview {
  margin-top: 1rem;
  border-radius: var(--radius-md);
  overflow: hidden;
  max-height: 300px;
}

.photo-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.form-actions {
  display: flex;
  gap: 1rem;
  margin-top: 1rem;
}

.form-actions button {
  flex: 1;
}

@media (max-width: 600px) {
  .form-row {
    grid-template-columns: 1fr;
  }

  .form-actions {
    flex-direction: column;
  }
}
</style>
