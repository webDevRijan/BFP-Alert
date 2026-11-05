import assert from "node:assert/strict";
import test from "node:test";
import {
  createRegistrationSubmitter,
  isRegistrationEligible,
  registrationPayload,
} from "../src/utils/validators.js";

const validForm = {
  name: "Juan Dela Cruz",
  email: "juan@example.com",
  phone: "09123456789",
  address: "123 Main Street",
  password: "password123",
  password_confirmation: "password123",
  agree: true,
};

test("registration stays disabled when required fields are incomplete", () => {
  assert.equal(isRegistrationEligible({ ...validForm, name: "" }), false);
});

test("registration enables only with valid fields and accepted consent", () => {
  assert.equal(isRegistrationEligible(validForm), true);
  assert.equal(isRegistrationEligible({ ...validForm, agree: false }), false);
  assert.equal(isRegistrationEligible(validForm, { loading: true }), false);
  assert.equal(
    isRegistrationEligible(validForm, { socialLoading: true }),
    false,
  );
});

test("invalid email and password values do not enable registration", () => {
  assert.equal(
    isRegistrationEligible({ ...validForm, email: "invalid-email" }),
    false,
  );
  assert.equal(
    isRegistrationEligible({ ...validForm, password: "short" }),
    false,
  );
});

test("registration payload sends both required consent values", () => {
  const payload = registrationPayload(validForm);

  assert.equal(payload.terms_accepted, true);
  assert.equal(payload.privacy_accepted, true);
  assert.equal("agree" in payload, false);
  assert.equal(
    registrationPayload({ ...validForm, agree: false }).terms_accepted,
    false,
  );
});

test("registration submission forwards one valid request and locks duplicates", async () => {
  let completeRequest;
  const requests = [];
  const submit = createRegistrationSubmitter((payload) => {
    requests.push(payload);
    if (requests.length > 1) return Promise.resolve({ user: { id: 1 } });

    return new Promise((resolve) => {
      completeRequest = resolve;
    });
  });

  const firstSubmission = submit(validForm);
  assert.equal(await submit(validForm), false);
  assert.equal(requests.length, 1);
  assert.equal(requests[0].terms_accepted, true);
  assert.equal(requests[0].privacy_accepted, true);

  completeRequest({ user: { id: 1 } });
  assert.deepEqual(await firstSubmission, { user: { id: 1 } });
  assert.deepEqual(await submit(validForm), { user: { id: 1 } });
  assert.equal(requests.length, 2);
});
