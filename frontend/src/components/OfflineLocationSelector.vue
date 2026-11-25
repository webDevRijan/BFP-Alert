<template>
  <section class="offline-location-selector" :aria-label="copy.locationFields">
    <div class="selector-grid">
      <label class="selector-field">
        <span>{{ copy.province }}</span>
        <input :value="catalog.province.name" type="text" disabled />
      </label>

      <label class="selector-field">
        <span>{{ copy.municipality }} <small>{{ requireAdministrativeLocation ? copy.alwaysRequired : copy.required }}</small></span>
        <select :value="municipalityCode" :disabled="disabled" @change="changeMunicipality">
          <option value="">{{ copy.chooseMunicipality }}</option>
          <option v-for="item in catalog.municipalities" :key="item.code" :value="item.code">
            {{ item.name }}
          </option>
        </select>
      </label>

      <label class="selector-field">
        <span>{{ copy.barangay }} <small>{{ requireAdministrativeLocation ? copy.alwaysRequired : copy.required }}</small></span>
        <select :value="barangayCode" :disabled="disabled || !selectedMunicipality" @change="changeBarangay">
          <option value="">{{ selectedMunicipality ? copy.chooseBarangay : copy.chooseMunicipalityFirst }}</option>
          <option v-for="item in barangays" :key="item.code" :value="item.code">
            {{ item.name }}
          </option>
        </select>
      </label>

      <label class="selector-field">
        <span>{{ copy.landmark }} <small>{{ copy.optional }}</small></span>
        <input
          :value="landmark"
          type="text"
          maxlength="255"
          :disabled="disabled"
          :placeholder="copy.landmarkPlaceholder"
          @input="$emit('update:landmark', $event.target.value)"
        />
      </label>

      <label class="selector-field full-width">
        <span>{{ copy.address }} <small>{{ copy.optional }}</small></span>
        <input
          :value="address"
          type="text"
          maxlength="500"
          :disabled="disabled"
          :placeholder="copy.addressPlaceholder"
          @input="$emit('update:address', $event.target.value)"
        />
      </label>
    </div>

    <p class="location-accuracy-note">
      <MapPin :size="15" />
      <span>{{ copy.accuracyNote }}</span>
    </p>
  </section>
</template>

<script setup>
import { computed } from "vue";
import { MapPin } from "lucide-vue-next";
import catalog from "../data/orientalMindoroLocations.json";

const props = defineProps({
  locale: { type: String, default: "en" },
  municipality: { type: String, default: "" },
  municipalityCode: { type: String, default: "" },
  barangay: { type: String, default: "" },
  barangayCode: { type: String, default: "" },
  landmark: { type: String, default: "" },
  address: { type: String, default: "" },
  disabled: { type: Boolean, default: false },
  requireAdministrativeLocation: { type: Boolean, default: false },
});

const emit = defineEmits([
  "update:province",
  "update:municipality",
  "update:municipalityCode",
  "update:barangay",
  "update:barangayCode",
  "update:landmark",
  "update:address",
]);

const messages = {
  en: {
    locationFields: "Offline-ready location fields",
    province: "Province",
    municipality: "Municipality / City",
    barangay: "Barangay",
    landmark: "Nearby landmark",
    address: "Sitio, street, building, or location details",
    required: "Required without GPS",
    alwaysRequired: "Required",
    optional: "Optional",
    chooseMunicipality: "Select municipality or city",
    chooseMunicipalityFirst: "Select a municipality first",
    chooseBarangay: "Select barangay",
    landmarkPlaceholder: "School, market, bridge, store, or other landmark",
    addressPlaceholder: "Example: Sitio Riverside, red house beside the covered court",
    accuracyNote: "Barangay selection is approximate. Add a landmark or address when possible so BFP can find the incident faster.",
  },
  fil: {
    locationFields: "Mga field ng lokasyon na gumagana offline",
    province: "Lalawigan",
    municipality: "Munisipalidad / Lungsod",
    barangay: "Barangay",
    landmark: "Malapit na palatandaan",
    address: "Sitio, kalye, gusali, o detalye ng lokasyon",
    required: "Kailangan kapag walang GPS",
    alwaysRequired: "Kailangan",
    optional: "Opsyonal",
    chooseMunicipality: "Piliin ang munisipalidad o lungsod",
    chooseMunicipalityFirst: "Pumili muna ng munisipalidad",
    chooseBarangay: "Piliin ang barangay",
    landmarkPlaceholder: "Paaralan, palengke, tulay, tindahan, o ibang palatandaan",
    addressPlaceholder: "Halimbawa: Sitio Riverside, pulang bahay sa tabi ng covered court",
    accuracyNote: "Tinatayang lugar lamang ang barangay. Magdagdag ng landmark o address kung maaari para mas mabilis itong mahanap ng BFP.",
  },
};

const copy = computed(() => messages[String(props.locale).toLowerCase().startsWith("fil") ? "fil" : "en"]);
const selectedMunicipality = computed(() =>
  catalog.municipalities.find((item) => item.code === props.municipalityCode) ||
  catalog.municipalities.find((item) => item.name === props.municipality) ||
  null,
);
const barangays = computed(() => selectedMunicipality.value?.barangays || []);

function changeMunicipality(event) {
  const item = catalog.municipalities.find((entry) => entry.code === event.target.value) || null;
  emit("update:province", catalog.province.name);
  emit("update:municipalityCode", item?.code || "");
  emit("update:municipality", item?.name || "");
  emit("update:barangayCode", "");
  emit("update:barangay", "");
}

function changeBarangay(event) {
  const item = barangays.value.find((entry) => entry.code === event.target.value) || null;
  emit("update:barangayCode", item?.code || "");
  emit("update:barangay", item?.name || "");
}
</script>

<style scoped>
.offline-location-selector { display: grid; gap: 0.7rem; }
.selector-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; }
.selector-field { display: grid; min-width: 0; gap: 0.3rem; }
.selector-field > span { color: var(--text-secondary); font-size: var(--bfp-font-meta); font-weight: 800; }
.selector-field small { color: #b45309; font-size: 0.72rem; font-weight: 750; }
.selector-field input, .selector-field select { box-sizing: border-box; width: 100%; min-width: 0; min-height: 2.7rem; padding: 0.62rem 0.7rem; border: 1px solid var(--border-light); border-radius: 0.62rem; background: var(--bg-primary); color: var(--text-primary); font: inherit; }
.selector-field input:focus, .selector-field select:focus { border-color: #dc2626; outline: 3px solid rgba(220, 38, 38, 0.1); }
.selector-field input:disabled { opacity: 0.78; cursor: not-allowed; }
.full-width { grid-column: 1 / -1; }
.location-accuracy-note { display: flex; align-items: flex-start; gap: 0.42rem; margin: 0; padding: 0.58rem 0.65rem; border: 1px solid rgba(37, 99, 235, 0.18); border-radius: 0.62rem; background: rgba(37, 99, 235, 0.055); color: var(--text-secondary); font-size: var(--bfp-font-meta); line-height: 1.45; }
.location-accuracy-note svg { flex: 0 0 auto; color: #2563eb; }
@media (max-width: 650px) { .selector-grid { grid-template-columns: 1fr; } .full-width { grid-column: auto; } }
</style>
