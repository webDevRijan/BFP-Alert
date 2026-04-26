<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Fire Extinguisher"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="detail-container">
          <div class="hero-section">
            <div class="hero-icon">
              <Flame size="64" />
            </div>
            <h2>Use a Fire Extinguisher Safely</h2>
            <p>Learn the PASS method to effectively fight small fires</p>
          </div>

          <div class="content-section">
            <h3>When to Use a Fire Extinguisher</h3>
            <p>
              Fire extinguishers work best on small, contained fires. Only use
              one if the fire is small, you're not trapped, and the exit is
              clear. If you're unsure, evacuate and call 911. Your safety is
              more important than stopping a fire.
            </p>

            <div class="warning-box">
              ⚠️ <strong>Never use an extinguisher on:</strong>
              <ul>
                <li>Large fires that are spreading</li>
                <li>Fires that completely block your exit</li>
                <li>Fires involving gas lines or appliances</li>
                <li>Electrical fires (unless using Class C extinguisher)</li>
              </ul>
            </div>

            <h3 style="margin-top: 2rem">The PASS Method - 4 Simple Steps</h3>

            <div class="steps-container">
              <div class="step">
                <div class="step-number">P</div>
                <div class="step-content">
                  <h4>Pull the Pin</h4>
                  <p>
                    Remove the safety pin at the top of the extinguisher. This
                    unlocks the handle mechanism. The pin prevents accidental
                    discharge during handling or storage. Hold the extinguisher
                    upright and pull firmly on the pin.
                  </p>
                </div>
              </div>

              <div class="step">
                <div class="step-number">A</div>
                <div class="step-content">
                  <h4>Aim at the Base</h4>
                  <p>
                    Point the nozzle or hose at the base (bottom) of the fire,
                    not the flames on top. The extinguishing agent needs to
                    reach the fuel source to stop the combustion reaction.
                    Position yourself about 6-8 feet away from the fire.
                  </p>
                </div>
              </div>

              <div class="step">
                <div class="step-number">S</div>
                <div class="step-content">
                  <h4>Squeeze the Handle</h4>
                  <p>
                    Press the handle firmly and smoothly. This triggers the
                    release of the extinguishing agent. Squeeze with a steady
                    motion - don't jab at it. Some extinguishers require you to
                    hold firmly for effective discharge. Keep both hands on the
                    extinguisher for control.
                  </p>
                </div>
              </div>

              <div class="step">
                <div class="step-number">S</div>
                <div class="step-content">
                  <h4>Sweep Side to Side</h4>
                  <p>
                    Move the nozzle back and forth in a sweeping motion across
                    the base of the fire. This distributes the extinguishing
                    agent evenly. Continue sweeping until the fire is completely
                    out. If the fire reignites, repeat the PASS method.
                  </p>
                </div>
              </div>
            </div>

            <h3 style="margin-top: 2rem">Types of Fire Extinguishers</h3>

            <div class="types-container">
              <div class="type-card">
                <div class="type-letter">A</div>
                <h4>Class A Fires</h4>
                <p>
                  <strong>Combustible Materials:</strong> Wood, paper, cloth,
                  plastic
                </p>
                <p>
                  Use for ordinary household items. Common in homes and offices.
                </p>
              </div>

              <div class="type-card">
                <div class="type-letter">B</div>
                <h4>Class B Fires</h4>
                <p>
                  <strong>Flammable Liquids:</strong> Gasoline, oil, grease,
                  paint
                </p>
                <p>Use for liquid fires. Common in garages and workshops.</p>
              </div>

              <div class="type-card">
                <div class="type-letter">C</div>
                <h4>Class C Fires</h4>
                <p>
                  <strong>Electrical Equipment:</strong> Appliances, wiring,
                  circuits
                </p>
                <p>
                  Use only non-conductive extinguishers. Never use water on
                  electrical fires.
                </p>
              </div>

              <div class="type-card">
                <div class="type-letter">K</div>
                <h4>Class K Fires</h4>
                <p>
                  <strong>Commercial Cooking:</strong> Vegetable oils, animal
                  fats
                </p>
                <p>Use in kitchens with commercial cooking equipment.</p>
              </div>
            </div>

            <div class="tips-box">
              <h3>Important Safety Tips</h3>
              <div class="tips-list">
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Never fight a fire alone - have someone call 911</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Always face the exit while fighting a fire</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>If the fire reignites, evacuate immediately</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Check extinguisher pressure gauge regularly</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Replace or refill extinguisher after any use</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    Keep extinguishers in accessible, clearly marked locations
                  </p>
                </div>
              </div>
            </div>

            <div class="visual-guide">
              <h3>Pre-Use Checklist</h3>
              <div class="checklist">
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Check pressure gauge monthly</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Extinguisher is in accessible location</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Know the correct type for your fire</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Safety pin is intact</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>No visible leaks or damage</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Exit path is clear before using</span>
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
  Flame,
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

.warning-box {
  background-color: var(--bg-primary);
  border-left: 4px solid #ff6b00;
  padding: 1.5rem;
  border-radius: 6px;
  margin-bottom: 2rem;
  color: var(--text-secondary);
}

.warning-box ul {
  margin: 0.75rem 0 0 0;
  padding-left: 1.5rem;
}

.warning-box li {
  margin-bottom: 0.5rem;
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

.step-content p {
  margin: 0;
  color: var(--text-secondary);
  line-height: 1.6;
}

.types-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.type-card {
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 1.5rem;
  text-align: center;
}

.type-letter {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 60px;
  height: 60px;
  background-color: #ff4444;
  color: white;
  border-radius: 50%;
  font-size: 1.8rem;
  font-weight: 700;
  margin-bottom: 1rem;
}

.type-card h4 {
  margin: 0 0 0.75rem 0;
  color: var(--text-primary);
}

.type-card p {
  margin: 0.5rem 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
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

  .types-container {
    grid-template-columns: repeat(2, 1fr);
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

  .step-content p {
    font-size: 0.9rem;
  }

  .types-container {
    grid-template-columns: 1fr;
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
