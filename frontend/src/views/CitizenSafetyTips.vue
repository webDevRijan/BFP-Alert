<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Safety Tips"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="tips-grid">
          <div class="tip-card" v-for="tip in safetyTips" :key="tip.id">
            <div class="tip-icon">
              <Shield size="32" />
            </div>
            <h3>{{ tip.title }}</h3>
            <p>{{ tip.description }}</p>
            <button class="learn-btn" @click="readMore(tip.id)">
              Learn More
            </button>
          </div>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { Shield } from "lucide-vue-next";

const theme = ref("light");
const router = useRouter();
const safetyTips = ref([
  {
    id: 1,
    title: "Evacuation Planning",
    description:
      "Create an evacuation plan with your family before an emergency occurs.",
  },
  {
    id: 2,
    title: "Smoke Detectors",
    description:
      "Install and maintain smoke detectors on every level of your home.",
  },
  {
    id: 3,
    title: "Fire Extinguisher Use",
    description: "Learn how to properly use a fire extinguisher (PASS method).",
  },
  {
    id: 4,
    title: "Emergency Kit",
    description:
      "Prepare an emergency kit with essentials like water, food, and first aid.",
  },
  {
    id: 5,
    title: "Meeting Place",
    description: "Designate a safe meeting place away from your home.",
  },
  {
    id: 6,
    title: "Fire Escape Route",
    description: "Know at least two ways out of every room in your house.",
  },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const readMore = (id) => {
  router.push(`/citizen/safety-tip/${id}`);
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

.tips-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1.5rem;
}

.tip-card {
  padding: 2rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  text-align: center;
  transition: all 0.2s ease;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.tip-card:hover {
  border-color: #ff4444;
  box-shadow: 0 4px 12px rgba(255, 68, 68, 0.1);
  transform: translateY(-2px);
}

.tip-icon {
  display: flex;
  justify-content: center;
  color: #ff4444;
}

.tip-card h3 {
  margin: 0;
  font-size: 1.1rem;
  color: var(--text-primary);
  font-weight: 600;
}

.tip-card p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.95rem;
  line-height: 1.5;
  flex: 1;
}

.learn-btn {
  padding: 0.6rem 1.2rem;
  background-color: #ff4444;
  color: white;
  border: none;
  border-radius: 4px;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.9rem;
  transition: all 0.2s ease;
}

.learn-btn:hover {
  background-color: #ff2222;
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

  .tips-grid {
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 1rem;
  }

  .tip-card {
    padding: 1.5rem;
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

  .tips-grid {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  .tip-card {
    padding: 1rem;
    gap: 0.75rem;
  }

  .tip-card h3 {
    font-size: 1rem;
  }

  .tip-card p {
    font-size: 0.9rem;
  }

  .learn-btn {
    padding: 0.5rem 1rem;
    font-size: 0.85rem;
  }
}
</style>
