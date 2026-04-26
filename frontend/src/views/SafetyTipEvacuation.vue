<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Evacuation Planning"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="detail-container">
          <div class="hero-section">
            <div class="hero-icon">
              <AlertTriangle size="64" />
            </div>
            <h2>Create Your Evacuation Plan</h2>
            <p>
              Prepare your family for quick and safe evacuation in emergencies
            </p>
          </div>

          <div class="content-section">
            <h3>Why Evacuation Planning Matters</h3>
            <p>
              An evacuation plan ensures that your family knows exactly what to
              do and where to go when a fire or emergency occurs. Family members
              who understand the plan will react faster and stay safer.
            </p>

            <div class="steps-container">
              <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                  <h4>Know Your Home Layout</h4>
                  <p>Draw a floor plan of your home showing:</p>
                  <ul>
                    <li>All exits and escape routes</li>
                    <li>Window locations for escape</li>
                    <li>Location of smoke detectors</li>
                    <li>Fire extinguisher locations</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                  <h4>Plan Two Exit Routes</h4>
                  <p>Plan at least two ways out of:</p>
                  <ul>
                    <li>Each bedroom</li>
                    <li>Living areas</li>
                    <li>Kitchen and dining areas</li>
                    <li>All levels of your home</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                  <h4>Identify a Meeting Place</h4>
                  <p>
                    Choose a location outside your home where everyone will
                    meet:
                  </p>
                  <ul>
                    <li>A tree, mailbox, or landmark in front of your house</li>
                    <li>Your neighbor's home</li>
                    <li>A nearby community center or park</li>
                    <li>Make sure it's far enough from the house to be safe</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">4</div>
                <div class="step-content">
                  <h4>Practice Your Plan</h4>
                  <p>Regular drills keep your family prepared:</p>
                  <ul>
                    <li>Practice your escape plan twice a year</li>
                    <li>Include all family members, including pets</li>
                    <li>Time how long it takes to evacuate</li>
                    <li>Identify problem areas and adjust your plan</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">5</div>
                <div class="step-content">
                  <h4>Communicate the Plan</h4>
                  <p>Ensure everyone understands the plan:</p>
                  <ul>
                    <li>Review routes with all family members</li>
                    <li>Teach children how to recognize exit signs</li>
                    <li>Discuss the meeting place multiple times</li>
                    <li>Keep important numbers accessible</li>
                  </ul>
                </div>
              </div>
            </div>

            <div class="tips-box">
              <h3>Important Tips</h3>
              <div class="tips-list">
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    Consider persons with mobility issues and plan accordingly
                  </p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Plan for evacuating with pets - have carriers ready</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Keep emergency contact information easily accessible</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>In a fire, crawl under smoke to avoid toxic fumes</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Once outside, NEVER go back inside for any reason</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Meet at your designated spot and call 911 from outside</p>
                </div>
              </div>
            </div>

            <div class="visual-guide">
              <h3>Quick Reference Checklist</h3>
              <div class="checklist">
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Created home floor plan with exit routes</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Identified two exits from each room</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Designated outdoor meeting place</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Discussed plan with all family members</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Practiced evacuation drills</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Planned for special needs or mobility issues</span>
                </label>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import {
  Menu,
  Moon,
  Sun,
  AlertTriangle,
  ChevronLeft,
  CheckCircle,
} from "lucide-vue-next";

const theme = ref("light");

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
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
  min-height: 100vh;
  background-color: var(--bg-primary);
}

.page-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem 2rem;
  background-color: var(--bg-secondary);
  border-bottom: 1px solid var(--border-light);
  position: sticky;
  top: 0;
  z-index: 50;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-left h1 {
  margin: 0;
  font-size: 1.75rem;
  color: var(--text-primary);
  font-weight: 700;
}

.menu-btn,
.back-btn {
  display: none;
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  padding: 0.5rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  justify-content: center;
  align-items: center;
}

.menu-btn:hover,
.back-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.theme-toggle-btn {
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  padding: 0.5rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.theme-toggle-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

.page-content {
  flex: 1;
  padding: 2rem;
  background-color: var(--bg-primary);
}

.detail-container {
  max-width: 900px;
  margin: 0 auto;
}

.hero-section {
  text-align: center;
  padding: 3rem 2rem;
  background-color: var(--bg-secondary);
  border-radius: 12px;
  border: 1px solid var(--border-light);
  margin-bottom: 3rem;
}

.hero-icon {
  display: flex;
  justify-content: center;
  color: #ff4444;
  margin-bottom: 1rem;
}

.hero-section h2 {
  margin: 1rem 0 0.5rem 0;
  font-size: 2rem;
  color: var(--text-primary);
  font-weight: 700;
}

.hero-section p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 1.1rem;
}

.content-section {
  background-color: var(--bg-secondary);
  padding: 2rem;
  border-radius: 12px;
  border: 1px solid var(--border-light);
}

.content-section h3 {
  margin-top: 0;
  margin-bottom: 1rem;
  font-size: 1.5rem;
  color: var(--text-primary);
  font-weight: 700;
}

.content-section p {
  color: var(--text-secondary);
  line-height: 1.8;
  margin-bottom: 1.5rem;
}

.steps-container {
  display: flex;
  flex-direction: column;
  gap: 2rem;
  margin-bottom: 2rem;
}

.step {
  display: flex;
  gap: 1.5rem;
  padding: 1.5rem;
  background-color: var(--bg-primary);
  border-radius: 8px;
  border-left: 4px solid #ff4444;
}

.step-number {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 50px;
  height: 50px;
  background-color: #ff4444;
  color: white;
  border-radius: 50%;
  font-size: 1.5rem;
  font-weight: 700;
  flex-shrink: 0;
}

.step-content h4 {
  margin: 0 0 0.75rem 0;
  font-size: 1.1rem;
  color: var(--text-primary);
  font-weight: 600;
}

.step-content ul {
  margin: 0;
  padding-left: 1.5rem;
  color: var(--text-secondary);
  line-height: 1.8;
}

.step-content li {
  margin-bottom: 0.5rem;
}

.tips-box {
  background-color: var(--bg-primary);
  border: 2px solid #ff4444;
  border-radius: 8px;
  padding: 2rem;
  margin-bottom: 2rem;
}

.tips-box h3 {
  margin-top: 0;
  color: #ff4444;
  font-size: 1.3rem;
}

.tips-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.tip-item {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
  color: var(--text-secondary);
}

.tip-item svg {
  color: #ff4444;
  flex-shrink: 0;
  margin-top: 0.25rem;
}

.visual-guide {
  background-color: var(--bg-primary);
  border-radius: 8px;
  padding: 2rem;
  border: 1px solid var(--border-light);
}

.visual-guide h3 {
  margin-top: 0;
  color: var(--text-primary);
}

.checklist {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.checkbox-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  cursor: pointer;
  color: var(--text-secondary);
  transition: all 0.2s ease;
}

.checkbox-item input[type="checkbox"] {
  cursor: pointer;
  width: 20px;
  height: 20px;
  accent-color: #ff4444;
}

.checkbox-item:hover {
  color: var(--text-primary);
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

  .menu-btn,
  .back-btn {
    display: flex;
  }

  .page-content {
    padding: 1rem;
  }

  .hero-section {
    padding: 2rem 1rem;
    margin-bottom: 2rem;
  }

  .hero-section h2 {
    font-size: 1.5rem;
  }

  .content-section {
    padding: 1.5rem;
  }

  .step {
    gap: 1rem;
    padding: 1rem;
  }

  .step-number {
    width: 40px;
    height: 40px;
    font-size: 1.2rem;
  }
}

@media (max-width: 480px) {
  .page-header-bar {
    padding: 0.75rem;
  }

  .header-left h1 {
    font-size: 1rem;
  }

  .menu-btn,
  .back-btn {
    padding: 0.4rem;
  }

  .page-content {
    padding: 0.75rem;
  }

  .hero-section {
    padding: 1.5rem 1rem;
    margin-bottom: 1.5rem;
  }

  .hero-section h2 {
    font-size: 1.2rem;
  }

  .hero-icon svg {
    width: 48px;
    height: 48px;
  }

  .content-section {
    padding: 1rem;
  }

  .content-section h3 {
    font-size: 1.2rem;
  }

  .step {
    gap: 0.75rem;
    padding: 0.75rem;
  }

  .step-number {
    width: 35px;
    height: 35px;
    font-size: 1rem;
  }

  .step-content h4 {
    font-size: 0.95rem;
  }

  .step-content ul {
    font-size: 0.9rem;
  }

  .tips-box {
    padding: 1.5rem;
  }

  .visual-guide {
    padding: 1.5rem;
  }

  .checkbox-item {
    font-size: 0.9rem;
  }
}
</style>
