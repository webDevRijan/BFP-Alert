<template>
  <Teleport to="body">
    <Transition name="composer-modal">
      <div v-if="open" class="composer-backdrop" @mousedown.self="requestClose">
        <section
          ref="dialogRef"
          class="composer-dialog"
          :class="{ 'compact-ui': compactLayout, 'reduce-motion-ui': reducedMotion }"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          @keydown.esc="requestClose"
        >
          <header class="composer-header">
            <div class="header-identity">
              <span class="header-icon">
                <PencilLine v-if="editing" :size="20" />
                <Megaphone v-else :size="20" />
              </span>
              <div>
                <span class="eyebrow">{{ editing ? t('composer.editEyebrow') : t('composer.createEyebrow') }}</span>
                <h2>{{ editing ? t('composer.editTitle') : t('composer.createTitle') }}</h2>
                <p>{{ editing ? t('composer.editHelp') : t('composer.createHelp') }}</p>
              </div>
            </div>
            <button class="close-button" type="button" :aria-label="t('actions.close')" :disabled="saving" @click="requestClose">
              <span class="close-glyph" aria-hidden="true"></span>
            </button>
          </header>

          <div class="composer-scroll">
            <section class="official-context">
              <span class="official-avatar"><ShieldCheck :size="18" /></span>
              <div>
                <strong>{{ t('composer.officialIdentity') }}</strong>
                <span>{{ t('composer.officialHelp') }}</span>
              </div>
              <span class="official-badge"><BadgeCheck :size="13" />{{ t('composer.official') }}</span>
            </section>

            <section class="form-section">
              <header class="section-heading">
                <span class="section-icon"><Settings2 :size="17" /></span>
                <div>
                  <strong>{{ t('composer.publishDetails') }}</strong>
                  <span>{{ t('composer.publishDetailsHelp') }}</span>
                </div>
              </header>
              <div class="option-grid">
                <label class="field">
                  <span>{{ t('composer.priority') }}</span>
                  <select v-model="draft.priority">
                    <option value="general">{{ t('priority.general') }}</option>
                    <option value="important">{{ t('priority.important') }}</option>
                    <option value="urgent">{{ t('priority.urgent') }}</option>
                  </select>
                </label>
                <label class="field">
                  <span>{{ t('composer.visibility') }}</span>
                  <select v-model="draft.status">
                    <option value="active">{{ t('composer.activeOption') }}</option>
                    <option value="archived">{{ t('composer.archivedOption') }}</option>
                  </select>
                </label>
              </div>
              <div class="publish-preview" :class="[draft.priority, draft.status]">
                <component :is="priorityIcon" :size="16" />
                <div>
                  <strong>{{ priorityPreviewTitle }}</strong>
                  <span>{{ visibilityPreview }}</span>
                </div>
              </div>
            </section>

            <section class="form-section">
              <header class="section-heading">
                <span class="section-icon"><FileText :size="17" /></span>
                <div>
                  <strong>{{ t('composer.messageSection') }}</strong>
                  <span>{{ t('composer.messageSectionHelp') }}</span>
                </div>
              </header>

              <label class="field">
                <span>{{ t('composer.titleLabel') }} <small>{{ t('composer.optional') }}</small></span>
                <input ref="titleInput" v-model="draft.title" type="text" maxlength="255" :placeholder="t('composer.titlePlaceholder')" />
              </label>

              <label class="field content-field">
                <span>{{ t('composer.announcementLabel') }}</span>
                <textarea v-model="draft.content" rows="8" maxlength="10000" :placeholder="t('composer.contentPlaceholder')"></textarea>
                <small class="counter">{{ draft.content.length.toLocaleString(locale.value || 'en-PH') }} / 10,000</small>
              </label>
            </section>

            <section class="form-section media-section">
              <header class="section-heading media-heading">
                <span class="section-icon"><ImagePlus :size="17" /></span>
                <div>
                  <strong>{{ t('composer.media') }}</strong>
                  <span>{{ t('composer.mediaHelp') }}</span>
                </div>
                <button class="media-action" type="button" @click="fileInput?.click()">
                  <ImagePlus :size="15" />{{ imagePreview ? t('composer.changePhoto') : t('composer.addPhoto') }}
                </button>
              </header>

              <input ref="fileInput" class="file-input" type="file" accept="image/jpeg,image/png,image/webp" @change="selectImage" />

              <div v-if="imagePreview" class="image-preview">
                <img :src="imagePreview" :alt="t('composer.previewAlt')" />
                <div class="image-overlay">
                  <span><ImageIcon :size="14" />{{ selectedFile?.name || t('composer.existingPhoto') }}</span>
                  <button type="button" @click="removeImage"><Trash2 :size="15" />{{ t('composer.remove') }}</button>
                </div>
              </div>
              <div v-else class="media-empty" @click="fileInput?.click()">
                <span><ImagePlus :size="22" /></span>
                <div>
                  <strong>{{ t('composer.noPhoto') }}</strong>
                  <small>{{ t('composer.noPhotoHelp') }}</small>
                </div>
              </div>
            </section>

            <div v-if="validationMessage" class="validation-message">
              <CircleAlert :size="16" />
              <span>{{ validationMessage }}</span>
            </div>
          </div>

          <footer class="composer-footer">
            <div class="footer-state">
              <Eye v-if="draft.status === 'active'" :size="14" />
              <Archive v-else :size="14" />
              <span>{{ draft.status === 'active' ? t('composer.footerActive') : t('composer.footerArchived') }}</span>
            </div>
            <div class="footer-actions">
              <button class="cancel-button" type="button" :disabled="saving" @click="requestClose">{{ t('actions.cancel') }}</button>
              <button class="save-button" type="button" :disabled="saving || !draft.content.trim()" @click="submit">
                <LoaderCircle v-if="saving" :size="16" class="spinning" />
                <Send v-else :size="16" />
                <span>{{ saveLabel }}</span>
              </button>
            </div>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from "vue";
import {
  Archive,
  BadgeCheck,
  CircleAlert,
  Eye,
  FileText,
  Image as ImageIcon,
  ImagePlus,
  LoaderCircle,
  Megaphone,
  PencilLine,
  Send,
  Settings2,
  ShieldCheck,
  Siren,
  Trash2,
  TriangleAlert,
} from "lucide-vue-next";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";

const messages = {
  en: {
    "actions.close": "Close announcement composer",
    "actions.cancel": "Cancel",
    "composer.editEyebrow": "Edit official post",
    "composer.createEyebrow": "New official post",
    "composer.editTitle": "Edit announcement",
    "composer.createTitle": "Create announcement",
    "composer.editHelp": "Update the public information already shown to citizens.",
    "composer.createHelp": "Prepare an official BFP update for the citizen feed.",
    "composer.officialIdentity": "Bureau of Fire Protection",
    "composer.officialHelp": "Publishing as an authorized BFP Administrator",
    "composer.official": "Official",
    "composer.publishDetails": "Publishing details",
    "composer.publishDetailsHelp": "Set attention level and citizen visibility.",
    "composer.priority": "Priority",
    "composer.visibility": "Visibility",
    "composer.activeOption": "Active — visible to citizens",
    "composer.archivedOption": "Archived — hidden from citizens",
    "composer.generalPreview": "General public information",
    "composer.importantPreview": "Important public notice",
    "composer.urgentPreview": "Urgent public-safety notice",
    "composer.visiblePreview": "This announcement will be visible to citizens.",
    "composer.hiddenPreview": "This announcement will remain hidden from the citizen feed.",
    "composer.messageSection": "Announcement message",
    "composer.messageSectionHelp": "Write the exact information citizens need to understand and act on.",
    "composer.titleLabel": "Title",
    "composer.optional": "Optional",
    "composer.titlePlaceholder": "Example: Fire Prevention Month Advisory",
    "composer.announcementLabel": "Announcement",
    "composer.contentPlaceholder": "Write the advisory, instructions, schedule, or safety information citizens should know...",
    "composer.media": "Announcement photo",
    "composer.mediaHelp": "JPG, PNG, or WebP · maximum 5 MB",
    "composer.addPhoto": "Add photo",
    "composer.changePhoto": "Change photo",
    "composer.previewAlt": "Announcement photo preview",
    "composer.existingPhoto": "Current announcement photo",
    "composer.remove": "Remove",
    "composer.noPhoto": "No photo attached",
    "composer.noPhotoHelp": "Add one only when it improves the public message.",
    "composer.invalidType": "Please choose a JPG, PNG, or WebP photo.",
    "composer.tooLarge": "The announcement photo must be 5 MB or smaller.",
    "composer.contentRequired": "Write an announcement before saving.",
    "composer.footerActive": "Will be visible to citizens",
    "composer.footerArchived": "Will remain archived",
    "composer.saving": "Saving...",
    "composer.saveChanges": "Save changes",
    "composer.publish": "Publish announcement",
    "composer.saveArchived": "Save archived",
    "priority.general": "General",
    "priority.important": "Important",
    "priority.urgent": "Urgent",
  },
  fil: {
    "actions.close": "Isara ang announcement composer",
    "actions.cancel": "Kanselahin",
    "composer.editEyebrow": "I-edit ang opisyal na post",
    "composer.createEyebrow": "Bagong opisyal na post",
    "composer.editTitle": "I-edit ang anunsyo",
    "composer.createTitle": "Gumawa ng anunsyo",
    "composer.editHelp": "I-update ang public information na nakikita na ng mamamayan.",
    "composer.createHelp": "Maghanda ng opisyal na BFP update para sa citizen feed.",
    "composer.officialIdentity": "Bureau of Fire Protection",
    "composer.officialHelp": "Nagpa-publish bilang awtorisadong BFP Administrator",
    "composer.official": "Opisyal",
    "composer.publishDetails": "Detalye ng pag-publish",
    "composer.publishDetailsHelp": "Itakda ang priority at visibility sa mamamayan.",
    "composer.priority": "Priority",
    "composer.visibility": "Visibility",
    "composer.activeOption": "Aktibo — makikita ng mamamayan",
    "composer.archivedOption": "Archived — nakatago sa mamamayan",
    "composer.generalPreview": "Pangkalahatang impormasyon sa publiko",
    "composer.importantPreview": "Mahalagang public notice",
    "composer.urgentPreview": "Urgent public-safety notice",
    "composer.visiblePreview": "Makikita ng mga mamamayan ang anunsyong ito.",
    "composer.hiddenPreview": "Mananatiling nakatago ang anunsyong ito sa citizen feed.",
    "composer.messageSection": "Mensahe ng anunsyo",
    "composer.messageSectionHelp": "Isulat nang malinaw ang impormasyong kailangang maintindihan at sundin ng mamamayan.",
    "composer.titleLabel": "Title",
    "composer.optional": "Opsyonal",
    "composer.titlePlaceholder": "Halimbawa: Fire Prevention Month Advisory",
    "composer.announcementLabel": "Anunsyo",
    "composer.contentPlaceholder": "Isulat ang advisory, instructions, schedule, o safety information na kailangang malaman ng mamamayan...",
    "composer.media": "Larawan ng anunsyo",
    "composer.mediaHelp": "JPG, PNG, o WebP · maximum 5 MB",
    "composer.addPhoto": "Magdagdag ng larawan",
    "composer.changePhoto": "Palitan ang larawan",
    "composer.previewAlt": "Preview ng announcement photo",
    "composer.existingPhoto": "Kasalukuyang announcement photo",
    "composer.remove": "Alisin",
    "composer.noPhoto": "Walang naka-attach na larawan",
    "composer.noPhotoHelp": "Magdagdag lamang kung makakatulong ito sa mensahe.",
    "composer.invalidType": "Pumili ng JPG, PNG, o WebP na larawan.",
    "composer.tooLarge": "Dapat 5 MB o mas maliit ang larawan.",
    "composer.contentRequired": "Magsulat muna ng anunsyo bago i-save.",
    "composer.footerActive": "Makikita ito ng mamamayan",
    "composer.footerArchived": "Mananatili itong archived",
    "composer.saving": "Sine-save...",
    "composer.saveChanges": "I-save ang pagbabago",
    "composer.publish": "I-publish ang anunsyo",
    "composer.saveArchived": "I-save bilang archived",
    "priority.general": "General",
    "priority.important": "Mahalaga",
    "priority.urgent": "Urgent",
  },
};

const props = defineProps({
  open: { type: Boolean, default: false },
  announcement: { type: Object, default: null },
  saving: { type: Boolean, default: false },
});
const emit = defineEmits(["update:open", "save"]);

const { compactLayout, reducedMotion } = useTheme();
const { t, locale } = useI18n(messages);

const dialogRef = ref(null);
const titleInput = ref(null);
const fileInput = ref(null);
const selectedFile = ref(null);
const previewObjectUrl = ref(null);
const imagePreview = ref("");
const removeExistingImage = ref(false);
const validationMessage = ref("");
let previousBodyOverflow = "";

const draft = reactive({ title: "", content: "", priority: "general", status: "active" });
const editing = computed(() => Boolean(props.announcement?.id));
const priorityIcon = computed(() => draft.priority === "urgent" ? Siren : draft.priority === "important" ? TriangleAlert : Megaphone);
const priorityPreviewTitle = computed(() => t(`composer.${draft.priority}Preview`));
const visibilityPreview = computed(() => draft.status === "active" ? t("composer.visiblePreview") : t("composer.hiddenPreview"));
const saveLabel = computed(() => {
  if (props.saving) return t("composer.saving");
  if (editing.value) return t("composer.saveChanges");
  return draft.status === "active" ? t("composer.publish") : t("composer.saveArchived");
});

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
  if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
    event.target.value = "";
    validationMessage.value = t("composer.invalidType");
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    event.target.value = "";
    validationMessage.value = t("composer.tooLarge");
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
    validationMessage.value = t("composer.contentRequired");
    return;
  }
  const form = new FormData();
  form.append("title", draft.title.trim());
  form.append("content", content);
  form.append("priority", draft.priority);
  form.append("status", draft.status);
  if (selectedFile.value) form.append("image", selectedFile.value);
  if (removeExistingImage.value) form.append("remove_image", "1");
  emit("save", { id: props.announcement?.id || null, form, status: draft.status });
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
    window.setTimeout(() => titleInput.value?.focus(), 80);
  } else {
    document.body.style.overflow = previousBodyOverflow;
    revokePreviewUrl();
  }
});
watch(() => props.announcement?.id, () => { if (props.open) populateDraft(); });
onBeforeUnmount(() => {
  revokePreviewUrl();
  if (typeof document !== "undefined") document.body.style.overflow = previousBodyOverflow;
});
</script>

<style scoped>
.composer-backdrop{position:fixed;inset:0;z-index:2200;display:grid;place-items:center;padding:1rem;background:rgba(15,23,42,.62);backdrop-filter:blur(4px)}.composer-dialog{display:flex;width:min(820px,100%);max-height:min(92vh,920px);flex-direction:column;overflow:hidden;border:1px solid var(--border-light);border-radius:14px;background:var(--bg-primary);color:var(--text-primary);box-shadow:0 28px 90px rgba(0,0,0,.32);outline:none}.composer-header{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.85rem 1rem;border-bottom:1px solid var(--border-light);background:#dc2626;color:#fff}.header-identity{display:flex;min-width:0;align-items:center;gap:.65rem}.header-icon{display:inline-flex;width:38px;height:38px;align-items:center;justify-content:center;flex-shrink:0;border-radius:10px;background:rgba(255,255,255,.16)}.eyebrow{display:block;margin-bottom:.08rem;color:rgba(255,255,255,.8);font-size:.58rem;font-weight:850;letter-spacing:.06em;text-transform:uppercase}.header-identity h2{margin:0;font-size:1rem}.header-identity p{margin:.12rem 0 0;color:rgba(255,255,255,.8);font-size:.68rem}.close-button{position:relative;z-index:3;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;flex-shrink:0;border:1px solid rgba(255,255,255,.55);border-radius:9px;background:rgba(255,255,255,.16);color:#fff!important;cursor:pointer}.close-button:hover:not(:disabled){background:rgba(255,255,255,.26);border-color:rgba(255,255,255,.82)}.close-glyph{position:relative;display:block;width:18px;height:18px;flex:0 0 18px}.close-glyph::before,.close-glyph::after{content:"";position:absolute;top:50%;left:50%;width:18px;height:2.5px;border-radius:999px;background:#fff!important;box-shadow:0 0 0 1px rgba(255,255,255,.04);transform-origin:center}.close-glyph::before{transform:translate(-50%,-50%) rotate(45deg)}.close-glyph::after{transform:translate(-50%,-50%) rotate(-45deg)}.composer-scroll{flex:1;overflow-y:auto;padding:.8rem}.official-context{display:flex;align-items:center;gap:.6rem;margin-bottom:.6rem;padding:.65rem .7rem;border:1px solid var(--border-light);border-radius:11px;background:var(--bg-secondary)}.official-avatar,.section-icon{display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;background:rgba(220,38,38,.09);color:#dc2626}.official-avatar{width:34px;height:34px;border-radius:10px}.official-context>div{min-width:0;flex:1}.official-context strong,.official-context span{display:block}.official-context strong{font-size:.75rem}.official-context>div span{margin-top:.08rem;color:var(--text-tertiary);font-size:.63rem}.official-badge{display:inline-flex!important;align-items:center;gap:.25rem!important;width:auto;padding:.3rem .42rem;border-radius:999px;background:rgba(22,163,74,.09);color:#16a34a!important;font-size:.6rem!important;font-weight:850}.form-section{margin-bottom:.6rem;padding:.72rem;border:1px solid var(--border-light);border-radius:11px;background:var(--bg-secondary)}.section-heading{display:flex;align-items:center;gap:.5rem;margin-bottom:.65rem}.section-icon{width:32px;height:32px;border-radius:9px}.section-heading>div{min-width:0;flex:1}.section-heading strong,.section-heading span{display:block}.section-heading strong{font-size:.76rem}.section-heading span{margin-top:.05rem;color:var(--text-tertiary);font-size:.62rem}.option-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}.field{display:flex;flex-direction:column;gap:.27rem;margin-bottom:.58rem}.field:last-child{margin-bottom:0}.field>span{font-size:.67rem;font-weight:800}.field>span small{color:var(--text-tertiary);font-weight:600}.field input,.field textarea,.field select{width:100%;border:1px solid var(--border-light);border-radius:9px;padding:.62rem .68rem;background:var(--bg-primary);color:var(--text-primary);font-size:.72rem}.field textarea{min-height:148px;resize:vertical;line-height:1.5}.counter{align-self:flex-end;color:var(--text-tertiary);font-size:.58rem}.publish-preview{display:flex;align-items:center;gap:.45rem;margin-top:.05rem;padding:.55rem .6rem;border-radius:9px;background:var(--bg-primary);color:var(--text-secondary)}.publish-preview.important{color:#ea580c}.publish-preview.urgent{color:#dc2626}.publish-preview>div strong,.publish-preview>div span{display:block}.publish-preview>div strong{font-size:.67rem}.publish-preview>div span{margin-top:.05rem;color:var(--text-tertiary);font-size:.59rem}.media-heading{margin-bottom:.55rem}.media-action{display:inline-flex;align-items:center;gap:.3rem;height:31px;padding:0 .5rem;border:1px solid var(--border-light);border-radius:8px;background:var(--bg-primary);color:var(--text-primary);font-size:.62rem;font-weight:800;cursor:pointer}.file-input{display:none}.image-preview{position:relative;overflow:hidden;border:1px solid var(--border-light);border-radius:10px;background:var(--bg-primary)}.image-preview img{display:block;width:100%;max-height:370px;object-fit:contain}.image-overlay{position:absolute;right:0;bottom:0;left:0;display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.5rem .6rem;background:linear-gradient(transparent,rgba(15,23,42,.82));color:#fff;font-size:.6rem}.image-overlay>span,.image-overlay button{display:inline-flex;align-items:center;gap:.28rem}.image-overlay button{border:0;border-radius:7px;padding:.34rem .42rem;background:rgba(220,38,38,.9);color:#fff;font-size:.6rem;font-weight:800;cursor:pointer}.media-empty{display:flex;align-items:center;gap:.55rem;padding:.75rem;border:1px dashed var(--border-light);border-radius:9px;background:var(--bg-primary);cursor:pointer}.media-empty>span{display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:9px;background:var(--bg-tertiary);color:var(--text-tertiary)}.media-empty strong,.media-empty small{display:block}.media-empty strong{font-size:.68rem}.media-empty small{margin-top:.08rem;color:var(--text-tertiary);font-size:.6rem}.validation-message{display:flex;align-items:flex-start;gap:.4rem;padding:.58rem .65rem;border:1px solid rgba(202,138,4,.22);border-radius:9px;background:rgba(202,138,4,.07);color:#a16207;font-size:.66rem}.composer-footer{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.65rem .8rem;border-top:1px solid var(--border-light);background:var(--bg-secondary)}.footer-state{display:flex;align-items:center;gap:.3rem;color:var(--text-tertiary);font-size:.62rem}.footer-actions{display:flex;gap:.4rem}.cancel-button,.save-button{display:inline-flex;height:36px;align-items:center;justify-content:center;gap:.34rem;padding:0 .65rem;border-radius:9px;font-size:.68rem;font-weight:800;cursor:pointer}.cancel-button{border:1px solid var(--border-light);background:var(--bg-primary);color:var(--text-primary)}.save-button{border:1px solid #dc2626;background:#dc2626;color:#fff}.save-button:disabled,.cancel-button:disabled,.close-button:disabled{opacity:.5;cursor:not-allowed}.spinning{animation:composerSpin .8s linear infinite}@keyframes composerSpin{to{transform:rotate(360deg)}}.composer-modal-enter-active,.composer-modal-leave-active{transition:opacity .16s ease}.composer-modal-enter-active .composer-dialog,.composer-modal-leave-active .composer-dialog{transition:transform .18s ease,opacity .18s ease}.composer-modal-enter-from,.composer-modal-leave-to{opacity:0}.composer-modal-enter-from .composer-dialog,.composer-modal-leave-to .composer-dialog{opacity:0;transform:translateY(12px) scale(.99)}.compact-ui .composer-scroll{padding:.6rem}.compact-ui .form-section{padding:.58rem;margin-bottom:.45rem}.reduce-motion-ui *{animation-duration:.001ms!important;transition-duration:.001ms!important}
@media(max-width:640px){.close-button{width:38px;height:38px;background:rgba(255,255,255,.18)}.composer-backdrop{padding:0}.composer-dialog{width:100%;height:100%;max-height:none;border:0;border-radius:0}.composer-header{padding:.72rem}.header-identity p{display:none}.option-grid{grid-template-columns:1fr}.media-heading{align-items:flex-start;flex-wrap:wrap}.media-action{margin-left:38px}.official-badge{display:none!important}.composer-footer{align-items:stretch;flex-direction:column}.footer-state{justify-content:center}.footer-actions>*{flex:1}.image-overlay{align-items:flex-start;flex-direction:column}}
</style>
