export const validators = {
  email: (email) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email),

  password: (password) => password && password.length >= 8,

  phone: (phone) => {
    // Accept Philippine phone format: 09XX XXX XXXX or +63 9XX XXX XXXX
    const cleaned = phone.replace(/\D/g, "");
    return cleaned.length >= 10 && cleaned.length <= 13;
  },

  required: (value) => {
    if (Array.isArray(value)) return value.length > 0;
    return value && String(value).trim().length > 0;
  },

  minLength: (value, min) => String(value).length >= min,

  maxLength: (value, max) => String(value).length <= max,

  match: (value, pattern) => pattern.test(value),

  latitude: (lat) => lat >= -90 && lat <= 90,

  longitude: (lon) => lon >= -180 && lon <= 180,

  coordinates: (lat, lon) =>
    validators.latitude(lat) && validators.longitude(lon),

  fileSize: (file, maxMB) => {
    const maxBytes = maxMB * 1024 * 1024;
    return file.size <= maxBytes;
  },

  fileType: (file, allowedTypes) => {
    return allowedTypes.includes(file.type);
  },

  url: (url) => {
    try {
      new URL(url);
      return true;
    } catch {
      return false;
    }
  },
};

export function validateIncidentForm(data) {
  const errors = {};

  if (!validators.required(data.title)) {
    errors.title = "Title is required";
  }

  if (!validators.required(data.location)) {
    errors.location = "Location is required";
  }

  if (
    !validators.required(data.latitude) ||
    !validators.latitude(data.latitude)
  ) {
    errors.latitude = "Valid latitude is required";
  }

  if (
    !validators.required(data.longitude) ||
    !validators.longitude(data.longitude)
  ) {
    errors.longitude = "Valid longitude is required";
  }

  if (!validators.required(data.description)) {
    errors.description = "Description is required";
  }

  if (data.description && !validators.minLength(data.description, 10)) {
    errors.description = "Description must be at least 10 characters";
  }

  return {
    isValid: Object.keys(errors).length === 0,
    errors,
  };
}

export function validateRegisterForm(data) {
  const errors = {};

  if (!validators.required(data.name)) {
    errors.name = "Name is required";
  } else if (!validators.minLength(data.name, 2)) {
    errors.name = "Name must be at least 2 characters";
  }

  if (!validators.required(data.email)) {
    errors.email = "Email is required";
  } else if (!validators.email(data.email)) {
    errors.email = "Invalid email format";
  }

  if (!validators.required(data.phone)) {
    errors.phone = "Phone number is required";
  } else if (!validators.phone(data.phone)) {
    errors.phone = "Invalid phone number format";
  }

  if (!validators.required(data.address)) {
    errors.address = "Address is required";
  }

  if (!validators.required(data.password)) {
    errors.password = "Password is required";
  } else if (!validators.password(data.password)) {
    errors.password = "Password must be at least 8 characters";
  }

  if (!validators.required(data.password_confirmation)) {
    errors.password_confirmation = "Confirm password is required";
  } else if (data.password !== data.password_confirmation) {
    errors.password_confirmation = "Passwords do not match";
  }

  return {
    isValid: Object.keys(errors).length === 0,
    errors,
  };
}

export function isRegistrationEligible(
  data,
  { loading = false, socialLoading = false } = {},
) {
  return (
    !loading &&
    !socialLoading &&
    Boolean(data.agree) &&
    validateRegisterForm(data).isValid
  );
}

export function registrationPayload(data) {
  const { agree, ...fields } = data;

  return {
    ...fields,
    terms_accepted: Boolean(agree),
    privacy_accepted: Boolean(agree),
  };
}

export function createRegistrationSubmitter(register) {
  let submitting = false;

  return async (data) => {
    if (submitting) return false;

    submitting = true;
    try {
      return await register(registrationPayload(data));
    } finally {
      submitting = false;
    }
  };
}

export function validateLoginForm(data) {
  const errors = {};

  if (!validators.required(data.email)) {
    errors.email = "Email is required";
  } else if (!validators.email(data.email)) {
    errors.email = "Invalid email format";
  }

  if (!validators.required(data.password)) {
    errors.password = "Password is required";
  }

  return {
    isValid: Object.keys(errors).length === 0,
    errors,
  };
}
