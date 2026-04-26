<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Emergency Kit"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="detail-container">
          <div class="hero-section">
            <div class="hero-icon">
              <Package size="64" />
            </div>
            <h2>Prepare Your Emergency Kit</h2>
            <p>
              Have essentials ready for evacuation and survival during
              emergencies
            </p>
          </div>

          <div class="content-section">
            <h3>Why an Emergency Kit Matters</h3>
            <p>
              An emergency kit ensures your family can survive safely during a
              fire or disaster. It should be easily accessible, portable, and
              regularly maintained. Keep one kit at home and consider keeping a
              smaller kit in your vehicle.
            </p>

            <h3 style="margin-top: 2rem">Essential Items to Include</h3>

            <div class="items-grid">
              <div class="item-card">
                <div class="item-icon">
                  <Droplets size="32" />
                </div>
                <h4>Water</h4>
                <ul>
                  <li>1 gallon per person per day</li>
                  <li>Keep for at least 3 days</li>
                  <li>Use sturdy, sealed containers</li>
                  <li>Replace every 6 months</li>
                </ul>
              </div>

              <div class="item-card">
                <div class="item-icon">
                  <Apple size="32" />
                </div>
                <h4>Food</h4>
                <ul>
                  <li>Non-perishable items for 3+ days</li>
                  <li>High-calorie foods recommended</li>
                  <li>Consider dietary restrictions</li>
                  <li>Include comfort foods for children</li>
                </ul>
              </div>

              <div class="item-card">
                <div class="item-icon">
                  <Pill size="32" />
                </div>
                <h4>First Aid</h4>
                <ul>
                  <li>Complete first aid kit</li>
                  <li>Personal medications (2+ weeks)</li>
                  <li>Prescription glasses if needed</li>
                  <li>Medical equipment (inhaler, EpiPen)</li>
                </ul>
              </div>

              <div class="item-card">
                <div class="item-icon">
                  <Lightbulb size="32" />
                </div>
                <h4>Light & Power</h4>
                <ul>
                  <li>Flashlights with batteries</li>
                  <li>Portable phone chargers</li>
                  <li>Candles and matches</li>
                  <li>Solar-powered charger</li>
                </ul>
              </div>

              <div class="item-card">
                <div class="item-icon">
                  <Radio size="32" />
                </div>
                <h4>Communication</h4>
                <ul>
                  <li>Battery-powered or hand-crank radio</li>
                  <li>Cell phone with emergency numbers</li>
                  <li>Whistle for signaling help</li>
                  <li>Paper and pencil</li>
                </ul>
              </div>

              <div class="item-card">
                <div class="item-icon">
                  <Shield size="32" />
                </div>
                <h4>Protection</h4>
                <ul>
                  <li>N95 masks for smoke</li>
                  <li>Sturdy shoes</li>
                  <li>Heavy gloves</li>
                  <li>Fire-resistant blanket</li>
                </ul>
              </div>

              <div class="item-card">
                <div class="item-icon">
                  <FileText size="32" />
                </div>
                <h4>Important Documents</h4>
                <ul>
                  <li>Copies of ID documents</li>
                  <li>Insurance policies</li>
                  <li>Medical records</li>
                  <li>Photos of valuable items</li>
                </ul>
              </div>

              <div class="item-card">
                <div class="item-icon">
                  <AlertTriangle size="32" />
                </div>
                <h4>Cleanup & Sanitation</h4>
                <ul>
                  <li>Wet wipes and hand sanitizer</li>
                  <li>Garbage bags and ties</li>
                  <li>Plastic sheeting and duct tape</li>
                  <li>Toilet paper and paper towels</li>
                </ul>
              </div>
            </div>

            <h3 style="margin-top: 2rem">Where to Store Your Kit</h3>

            <div class="storage-box">
              <div class="storage-item">
                <Zap size="24" />
                <div>
                  <h4>Main Kit at Home</h4>
                  <p>
                    Store in an easily accessible location everyone knows about.
                    Consider: under bed, hall closet, or garage. Use a backpack
                    or sturdy container.
                  </p>
                </div>
              </div>

              <div class="storage-item">
                <Zap size="24" />
                <div>
                  <h4>Vehicle Kit</h4>
                  <p>
                    Keep a smaller kit in your car with water, first aid,
                    flashlight, phone charger, and important documents.
                  </p>
                </div>
              </div>

              <div class="storage-item">
                <Zap size="24" />
                <div>
                  <h4>Work Kit</h4>
                  <p>
                    Keep a small kit at your workplace. Include comfortable
                    walking shoes and a few essential items.
                  </p>
                </div>
              </div>

              <div class="storage-item">
                <Zap size="24" />
                <div>
                  <h4>Go Bag for Quick Evacuation</h4>
                  <p>
                    Have a pre-packed bag ready with essentials for quick
                    grab-and-go evacuation. Keep by main entrance.
                  </p>
                </div>
              </div>
            </div>

            <div class="tips-box">
              <h3>Important Tips</h3>
              <div class="tips-list">
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Review and update your kit every 6 months</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Rotate water and non-perishable foods regularly</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Include items for pets and special needs family members</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Practice accessing and using kit items</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    Keep copies of important documents in waterproof container
                  </p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Label all containers clearly</p>
                </div>
              </div>
            </div>

            <div class="visual-guide">
              <h3>Maintenance Checklist</h3>
              <div class="checklist">
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Kit stored in accessible location</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>All family members know where kit is</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Water checked and rotated</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Food items not expired</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Medications up to date</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Batteries tested and working</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Documents current and accessible</span>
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
  Package,
  ChevronLeft,
  CheckCircle,
  Droplets,
  Apple,
  Pill,
  Lightbulb,
  Radio,
  Shield,
  FileText,
  AlertTriangle,
  Zap,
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

.items-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.item-card {
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 1.5rem;
  text-align: center;
}

.item-icon {
  display: flex;
  justify-content: center;
  color: #ff4444;
  margin-bottom: 1rem;
}

.item-card h4 {
  margin: 0 0 0.75rem 0;
  color: var(--text-primary);
  font-weight: 600;
}

.item-card ul {
  margin: 0;
  padding-left: 1.5rem;
  color: var(--text-secondary);
  font-size: 0.9rem;
  line-height: 1.6;
  text-align: left;
}

.item-card li {
  margin-bottom: 0.5rem;
}

.storage-box {
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 2rem;
  margin-bottom: 2rem;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.storage-item {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
}

.storage-item svg {
  color: #ff4444;
  flex-shrink: 0;
  margin-top: 0.25rem;
}

.storage-item h4 {
  margin: 0 0 0.5rem 0;
  color: var(--text-primary);
}

.storage-item p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.95rem;
  line-height: 1.6;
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

  .items-grid {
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

  .items-grid {
    grid-template-columns: 1fr;
  }

  .item-card {
    padding: 1rem;
  }

  .storage-box {
    padding: 1.5rem;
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
