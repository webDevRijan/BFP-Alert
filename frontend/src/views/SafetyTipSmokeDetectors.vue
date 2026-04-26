<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Smoke Detectors"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="detail-container">
          <div class="hero-section">
            <div class="hero-icon">
              <AlertCircle size="64" />
            </div>
            <h2>Install and Maintain Smoke Detectors</h2>
            <p>
              Early detection saves lives and gives you precious time to escape
            </p>
          </div>

          <div class="content-section">
            <h3>Why Smoke Detectors Are Critical</h3>
            <p>
              Working smoke detectors can cut your risk of dying in a fire
              nearly in half. Most fires happen at night when people are
              sleeping. A smoke detector gives you an early warning to escape
              before the fire gets dangerous.
            </p>

            <div class="steps-container">
              <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                  <h4>Installation Locations</h4>
                  <p>Place smoke detectors in these locations:</p>
                  <ul>
                    <li>Inside every bedroom</li>
                    <li>Outside sleeping areas</li>
                    <li>On every level of your home (including basement)</li>
                    <li>In hallways and living rooms</li>
                    <li>
                      Near kitchens (use heat detectors to avoid false alarms)
                    </li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                  <h4>Installation Height</h4>
                  <p>Proper placement ensures optimal detection:</p>
                  <ul>
                    <li>Mount detectors on ceilings or high on walls</li>
                    <li>At least 4 inches from any wall or corner</li>
                    <li>Keep away from windows and doors</li>
                    <li>Avoid placing near air conditioning vents</li>
                    <li>Keep 6 inches away from ceiling fans</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                  <h4>Testing Your Detectors</h4>
                  <p>Regular testing ensures they work when needed:</p>
                  <ul>
                    <li>Test every month by pressing the test button</li>
                    <li>The alarm should sound loudly</li>
                    <li>If it doesn't work, check batteries first</li>
                    <li>If alarm is weak, clean the detector</li>
                    <li>Replace non-functioning detectors immediately</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">4</div>
                <div class="step-content">
                  <h4>Battery Replacement</h4>
                  <p>Keep batteries fresh and functional:</p>
                  <ul>
                    <li>Replace batteries twice a year</li>
                    <li>Change batteries when daylight saving time changes</li>
                    <li>Use quality, long-lasting batteries</li>
                    <li>Detectors should chirp when battery is low</li>
                    <li>Replace chirping detectors within 30 days</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">5</div>
                <div class="step-content">
                  <h4>Types of Smoke Detectors</h4>
                  <p>Choose the right type for your home:</p>
                  <ul>
                    <li>
                      <strong>Ionization:</strong> Better for flaming fires
                    </li>
                    <li>
                      <strong>Photoelectric:</strong> Better for smoldering
                      fires
                    </li>
                    <li>
                      <strong>Dual-sensor:</strong> Best protection (detects
                      both types)
                    </li>
                    <li>
                      <strong>Hardwired:</strong> Interconnected for whole-home
                      alerts
                    </li>
                    <li>
                      <strong>Battery-powered:</strong> Easy installation,
                      portable
                    </li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">6</div>
                <div class="step-content">
                  <h4>Maintenance Schedule</h4>
                  <p>Create a maintenance routine:</p>
                  <ul>
                    <li>Monthly: Test all detectors</li>
                    <li>Every 3 months: Vacuum around detectors</li>
                    <li>Every 6 months: Replace batteries</li>
                    <li>Annually: Deep clean detectors</li>
                    <li>Every 10 years: Replace entire unit</li>
                  </ul>
                </div>
              </div>
            </div>

            <div class="tips-box">
              <h3>Important Tips</h3>
              <div class="tips-list">
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Never disable or remove batteries from smoke detectors</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    Don't paint over smoke detectors as it blocks smoke entry
                  </p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Install interconnected detectors for faster alerts</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Teach children to recognize the alarm sound</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Use dual-sensor detectors for maximum protection</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    Consider wireless interconnected systems for easy
                    installation
                  </p>
                </div>
              </div>
            </div>

            <div class="visual-guide">
              <h3>Installation Checklist</h3>
              <div class="checklist">
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Detectors in all bedrooms</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Detectors outside sleeping areas</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Detectors on all home levels</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span
                    >All detectors mounted properly (ceiling/high wall)</span
                  >
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Batteries installed and fresh</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>All detectors tested monthly</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Maintenance schedule created</span>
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
  AlertCircle,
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
