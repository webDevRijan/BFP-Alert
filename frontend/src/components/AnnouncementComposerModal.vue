<template>
  <Teleport to="body">
    <Transition name="composer-modal">
      <div v-if="open" class="composer-backdrop" @mousedown.self="requestClose">
        <section
          ref="dialogRef"
          class="composer-dialog"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          @keydown.esc="requestClose"
        >
          <header class="composer-header">
            <div class="header-title">
              <div class="header-icon">
                <PencilLine v-if="editing" :size="21" />
                <Megaphone v-else :size="21" />
              </div>
              <div>
                <h2>{{ editing ? "Edit announcement" : "Create announcement" }}</h2>
                <p>
                  {{
                    editing
                      ? "Update the official post shown to citizens."
                      : "Publish an official BFP update to the citizen feed."
                  }}
                </p>
              </div>
            </div>

            <button
              class="close-button"
              type="button"
              aria-label="Close announcement composer"
              :disabled="saving"
              @click="requestClose"
            >
              <X :size="20" />
            </button>
          </header>

          <div class="composer-scroll">
            <div class="official-row">
              <div class="official-avatar"><ShieldCheck :size="18" /></div>
              <div>
                <strong>Bureau of Fire Protection</strong>
                <span>Posting as BFP Administrator</span>
              </div>
            </div>

            <label class="field">
              <span>Title <small>Optional</small></span>
              <input
                ref="titleInput"
                v-model="draft.title"
                type="text"
                maxlength="255"
                placeholder="Example: Fire Prevention Month Advisory"
              />
            </label>

            <label class="field">
              <span>Announcement</span>
              <textarea
                v-model="draft.content"
                rows="7"
                maxlength="10000"
                placeholder="Write the advisory, instructions, schedule, or safety information citizens should know..."
              ></textarea>
              <small class="counter">{{ draft.content.length.toLocaleString() }} / 10,000</small>
            </label>

            <div class="option-grid">
              <label class="field">
                <span>Priority</span>
                <select v-model="draft.priority">
                  <option value="general">General</option>
                  <option value="important">Important</option>
                  <option value="urgent">Urgent</option>
                </select>
              </label>

              <label class="field">
                <span>Visibility</span>
                <select v-model="draft.status">
                  <option value="active">Active — visible to citizens</option>
                  <option value="archived">Archived — hidden from citizens</option>
                </select>
              </label>
            </div>

            <section class="photo-block">
              <div class="photo-heading">
                <div>
                  <strong>Photo</strong>
                  <span>JPG, PNG, or WebP · maximum 5 MB</span>
                </div>
                <button class="photo-button" type="button" @click="fileInput?.click()">
                  <ImagePlus :size="16" />
                  {{ imagePreview ? "Change photo" : "Add photo" }}
                </button>
              </div>

              <input
                ref="fileInput"
                class="file-input"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                @change="selectImage"
              />

              <div v-if="imagePreview" class="image-preview">
                <img :src="imagePreview" alt="Announcement photo preview" />
                <button class="remove-image" type="button" @click="removeImage">
                  <Trash2 :size="16" /> Remove
                </button>
              </div>
            </section>

            <div v-if="validationMessage" class="validation-message">
              <CircleAlert :size="17" />
              <span>{{ validationMessage }}</span>
            </div>
          </div>

          <footer class="composer-footer">
            <button class="cancel-button" type="button" :disabled="saving" @click="requestClose">
              Cancel
            </button>
            <button
              class="save-button"
              type="button"
              :disabled="saving || !draft.content.trim()"
              @click="submit"
            >
              <LoaderCircle v-if="saving" :size="17" class="spinning" />
              <Send v-else :size="17" stroke-width="2.6" />
              <span>
                {{
                  saving
                    ? "Saving..."
                    : editing
                      ? "Save changes"
                      : draft.status === "active"
                        ? "Publish"
                        : "Save archived"
                }}
              </span>
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from "vue";
import {
  CircleAlert, ImagePlus, LoaderCircle, Megaphone, PencilLine,
  Send, ShieldCheck, Trash2, X,
} from "lucide-vue-next";

const props = defineProps({
  open: { type: Boolean, default: false },
  announcement: { type: Object, default: null },
  saving: { type: Boolean, default: false },
});
const emit = defineEmits(["update:open", "save"]);

const dialogRef = ref(null);
const titleInput = ref(null);
const fileInput = ref(null);
const selectedFile = ref(null);
const previewObjectUrl = ref(null);
const imagePreview = ref("");
const removeExistingImage = ref(false);
const validationMessage = ref("");
let previousBodyOverflow = "";

const draft = reactive({
  title: "",
  content: "",
  priority: "general",
  status: "active",
});

const editing = computed(() => Boolean(props.announcement?.id));

function populateDraft() {
  revokePreviewUrl();
  selectedFile.value = null;
  removeExistingImage.value = false;
  validationMessage.value = "";
  Object.assign(draft, {
    title: props.announcement?.title || "",
    content: props.announcement?.content || "",
    priority: props.announcement?.priority || "general",
    status: props.announcement?.status || "active",
  });
  imagePreview.value = props.announcement?.image || "";
  if (fileInput.value) fileInput.value.value = "";
}

function requestClose() {
  if (!props.saving) emit("update:open", false);
}

function selectImage(event) {
  const file = event.target.files?.[0];
  if (!file) return;
  const allowed = ["image/jpeg", "image/png", "image/webp"];

  if (!allowed.includes(file.type)) {
    event.target.value = "";
    validationMessage.value = "Please choose a JPG, PNG, or WebP photo.";
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    event.target.value = "";
    validationMessage.value = "The announcement photo must be 5 MB or smaller.";
    return;
  }

  validationMessage.value = "";
  revokePreviewUrl();
  selectedFile.value = file;
  previewObjectUrl.value = URL.createObjectURL(file);
  imagePreview.value = previewObjectUrl.value;
  removeExistingImage.value = false;
}

function removeImage() {
  const hadExistingImage = Boolean(props.announcement?.image);
  revokePreviewUrl();
  selectedFile.value = null;
  imagePreview.value = "";
  removeExistingImage.value = hadExistingImage;
  if (fileInput.value) fileInput.value.value = "";
}

function submit() {
  const content = draft.content.trim();
  if (!content) {
    validationMessage.value = "Write an announcement before saving.";
    return;
  }

  const form = new FormData();
  form.append("title", draft.title.trim());
  form.append("content", content);
  form.append("priority", draft.priority);
  form.append("status", draft.status);
  if (selectedFile.value) form.append("image", selectedFile.value);
  if (removeExistingImage.value) form.append("remove_image", "1");

  emit("save", {
    id: props.announcement?.id || null,
    form,
    status: draft.status,
  });
}

function revokePreviewUrl() {
  if (previewObjectUrl.value) {
    URL.revokeObjectURL(previewObjectUrl.value);
    previewObjectUrl.value = null;
  }
}

watch(() => props.open, async (isOpen) => {
  if (typeof document === "undefined") return;
  if (isOpen) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    populateDraft();
    await nextTick();
    dialogRef.value?.focus();
    window.setTimeout(() => titleInput.value?.focus(), 100);
  } else {
    document.body.style.overflow = previousBodyOverflow;
    revokePreviewUrl();
  }
});

watch(() => props.announcement?.id, () => {
  if (props.open) populateDraft();
});

onBeforeUnmount(() => {
  revokePreviewUrl();
  if (typeof document !== "undefined") document.body.style.overflow = previousBodyOverflow;
});
</script>

<style scoped>
.composer-backdrop{position:fixed;inset:0;z-index:2200;display:grid;place-items:center;padding:1.25rem;background:rgba(15,23,42,.6);backdrop-filter:blur(4px)}
.composer-dialog{display:flex;width:min(760px,100%);max-height:min(88vh,880px);flex-direction:column;overflow:hidden;border:1px solid var(--border-light);border-radius:22px;background:var(--bg-primary);color:var(--text-primary);box-shadow:0 30px 90px rgba(0,0,0,.3);outline:none}
.composer-header{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-shrink:0;padding:1rem 1.1rem;border-bottom:1px solid var(--border-light)}.header-title{display:flex;align-items:center;gap:.7rem}.header-icon{display:inline-flex;width:42px;height:42px;align-items:center;justify-content:center;border-radius:14px;background:rgba(239,68,68,.1);color:#dc2626}.header-title h2{margin:0;font-size:1.05rem}.header-title p{margin:.18rem 0 0;color:var(--text-tertiary);font-size:.72rem}.close-button{display:inline-flex;width:38px;height:38px;align-items:center;justify-content:center;border:1px solid var(--border-light);border-radius:12px;background:var(--bg-secondary);color:var(--text-secondary);cursor:pointer}
.composer-scroll{flex:1;overflow-y:auto;padding:1.1rem}.official-row{display:flex;align-items:center;gap:.65rem;margin-bottom:1rem;padding:.75rem;border:1px solid var(--border-light);border-radius:14px;background:var(--bg-secondary)}.official-avatar{display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:12px;background:rgba(239,68,68,.1);color:#dc2626}.official-row strong,.official-row span{display:block}.official-row strong{font-size:.8rem}.official-row span{color:var(--text-tertiary);font-size:.68rem}
.field{display:flex;flex-direction:column;gap:.4rem;margin-bottom:.85rem}.field>span{font-size:.8rem;font-weight:800}.field>span small{color:var(--text-tertiary);font-weight:600}.field input,.field textarea,.field select{width:100%;border:1px solid var(--border-light);border-radius:11px;padding:.7rem .78rem;background:var(--bg-secondary);color:var(--text-primary)}.field textarea{resize:vertical;line-height:1.5}.counter{align-self:flex-end;color:var(--text-tertiary);font-size:.67rem}.option-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem}
.photo-block{padding:.85rem;border:1px solid var(--border-light);border-radius:14px;background:var(--bg-secondary)}.photo-heading{display:flex;align-items:center;justify-content:space-between;gap:.8rem}.photo-heading strong,.photo-heading span{display:block}.photo-heading strong{font-size:.8rem}.photo-heading span{color:var(--text-tertiary);font-size:.68rem}.photo-button,.remove-image,.cancel-button,.save-button{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;cursor:pointer}.photo-button{padding:.5rem .65rem;border:1px solid var(--border-light);border-radius:9px;background:var(--bg-primary);color:var(--text-primary);font-size:.74rem;font-weight:800}.file-input{display:none}.image-preview{position:relative;overflow:hidden;margin-top:.8rem;border:1px solid var(--border-light);border-radius:13px;background:var(--bg-primary)}.image-preview img{display:block;width:100%;max-height:430px;object-fit:contain}.remove-image{position:absolute;right:.65rem;bottom:.65rem;padding:.45rem .6rem;border:0;border-radius:9px;background:rgba(15,23,42,.78);color:#fff;font-size:.72rem;font-weight:800}.validation-message{display:flex;gap:.5rem;margin-top:.8rem;padding:.7rem;border:1px solid rgba(245,158,11,.25);border-radius:11px;background:rgba(245,158,11,.08);color:#b45309;font-size:.76rem}
.composer-footer{display:flex;justify-content:flex-end;gap:.6rem;flex-shrink:0;padding:.85rem 1rem;border-top:1px solid var(--border-light)}.cancel-button,.save-button{min-height:40px;padding:.55rem .8rem;border-radius:10px;font-size:.78rem;font-weight:800}.cancel-button{border:1px solid var(--border-light);background:var(--bg-secondary);color:var(--text-secondary)}.save-button{border:0;background:#dc2626;color:#fff}.save-button svg{color:#fff;stroke:currentColor}.save-button:disabled,.cancel-button:disabled,.close-button:disabled{opacity:.55}
.spinning{animation:composerSpin .8s linear infinite}@keyframes composerSpin{to{transform:rotate(360deg)}}.composer-modal-enter-active,.composer-modal-leave-active{transition:opacity .18s ease}.composer-modal-enter-active .composer-dialog,.composer-modal-leave-active .composer-dialog{transition:transform .2s ease,opacity .2s ease}.composer-modal-enter-from,.composer-modal-leave-to{opacity:0}.composer-modal-enter-from .composer-dialog,.composer-modal-leave-to .composer-dialog{opacity:0;transform:translateY(18px) scale(.985)}
@media(max-width:640px){.composer-backdrop{align-items:end;padding:0}.composer-dialog{width:100%;max-height:94vh;border-radius:22px 22px 0 0}.option-grid{grid-template-columns:1fr}.photo-heading{align-items:flex-start;flex-direction:column}.composer-footer button{flex:1}}
</style>
