<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Meeting Place"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="detail-container">
          <div class="hero-section">
            <div class="hero-icon">
              <MapPin size="64" />
            </div>
            <h2>Designate a Safe Meeting Place</h2>
            <p>Ensure your family knows where to reunite after evacuation</p>
          </div>

          <div class="content-section">
            <h3>Why a Meeting Place is Critical</h3>
            <p>
              During an emergency, family members may be separated. A designated
              meeting place helps everyone reunite safely without creating
              confusion. Family members should know this location by heart and
              understand why it's important.
            </p>

            <h3 style="margin-top: 2rem">Choosing Your Meeting Place</h3>

            <div class="criteria-container">
              <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                  <h4>Location Safety</h4>
                  <p>Choose a location that is:</p>
                  <ul>
                    <li>At least 300 feet away from your home</li>
                    <li>Outside the evacuation zone/emergency area</li>
                    <li>
                      Away from fire hazards (trees, buildings, power lines)
                    </li>
                    <li>In an open area where everyone can see each other</li>
                    <li>Away from traffic and dangerous roads</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                  <h4>Easy to Remember</h4>
                  <p>Pick a recognizable location such as:</p>
                  <ul>
                    <li>A nearby tree in your front yard</li>
                    <li>A mailbox with a distinctive color or number</li>
                    <li>A street sign or landmark</li>
                    <li>Your neighbor's driveway</li>
                    <li>A park or community center</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                  <h4>Accessible to All</h4>
                  <p>Consider family members' abilities:</p>
                  <ul>
                    <li>Accessible for elderly family members</li>
                    <li>Safe for young children to reach</li>
                    <li>Easy to navigate for those with mobility issues</li>
                    <li>Close enough for everyone to walk to quickly</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">4</div>
                <div class="step-content">
                  <h4>Complete Planning</h4>
                  <p>Plan multiple meeting places:</p>
                  <ul>
                    <li>Inside your neighborhood (primary meeting place)</li>
                    <li>Outside your neighborhood (if home area is unsafe)</li>
                    <li>At a workplace or school</li>
                    <li>Out of town (if entire area is evacuated)</li>
                  </ul>
                </div>
              </div>
            </div>

            <h3 style="margin-top: 2rem">Meeting Place Examples</h3>

            <div class="examples-container">
              <div class="example-card">
                <div class="example-icon">
                  <Trees size="32" />
                </div>
                <h4>Front Yard Tree</h4>
                <p>
                  "Meet at the big oak tree in front of our house" - Easy for
                  children to remember, visible landmark
                </p>
              </div>

              <div class="example-card">
                <div class="example-icon">
                  <home size="32" />
                </div>
                <h4>Neighbor's House</h4>
                <p>
                  "Meet at the neighbor's house next door" - Good if your home
                  is affected, familiar location
                </p>
              </div>

              <div class="example-card">
                <div class="example-icon">
                  <MapPin size="32" />
                </div>
                <h4>Street Mailbox</h4>
                <p>
                  "Meet at the red mailbox at the corner" - Distinctive marker,
                  easy to describe
                </p>
              </div>

              <div class="example-card">
                <div class="example-icon">
                  <Landmark size="32" />
                </div>
                <h4>Park or Plaza</h4>
                <p>
                  "Meet at the fountain in the park" - Open space, easily
                  recognizable, safe from fire
                </p>
              </div>
            </div>

            <h3 style="margin-top: 2rem">Communication Plan</h3>

            <div class="communication-box">
              <div class="comm-item">
                <div class="comm-number">1</div>
                <div>
                  <h4>Choose an Out-of-State Contact</h4>
                  <p>
                    Select a trusted friend or relative outside your area.
                    Everyone should have this number. During emergencies, it's
                    often easier to reach someone out of town than locally.
                  </p>
                </div>
              </div>

              <div class="comm-item">
                <div class="comm-number">2</div>
                <div>
                  <h4>Exchange Important Numbers</h4>
                  <p>
                    Write down and memorize out-of-state contact's phone number.
                    Include workplace numbers and cell numbers. Consider a
                    password for verification.
                  </p>
                </div>
              </div>

              <div class="comm-item">
                <div class="comm-number">3</div>
                <div>
                  <h4>Create a Contact List</h4>
                  <p>
                    Post a list on refrigerator with: out-of-state contact,
                    emergency services, family members' numbers, meeting place
                    address and description.
                  </p>
                </div>
              </div>

              <div class="comm-item">
                <div class="comm-number">4</div>
                <div>
                  <h4>Practice the Plan Regularly</h4>
                  <p>
                    During family meetings or drills, practice calling the
                    out-of-state contact. Make sure children know how to use a
                    phone to call for help.
                  </p>
                </div>
              </div>
            </div>

            <div class="tips-box">
              <h3>Important Tips</h3>
              <div class="tips-list">
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Teach children the exact address of meeting place</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    Make meeting place address visible (painted on curb/rock)
                  </p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    Include meeting place information in emergency contact list
                  </p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Share meeting place with babysitters and caregivers</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Never go back inside for any reason</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>Call out-of-state contact to report status</p>
                </div>
              </div>
            </div>

            <div class="visual-guide">
              <h3>Family Plan Checklist</h3>
              <div class="checklist">
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Primary meeting place chosen and discussed</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Backup meeting places identified</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Meeting place is 300+ feet away from home</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Out-of-state contact chosen</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Contact list created and posted</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>All family members know meeting place</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Babysitters know meeting place</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Plan reviewed annually</span>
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
  MapPin,
  ChevronLeft,
  CheckCircle,
  Trees,
  Landmark,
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

.criteria-container {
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

.examples-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.example-card {
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 1.5rem;
  text-align: center;
}

.example-icon {
  display: flex;
  justify-content: center;
  color: #ff4444;
  margin-bottom: 1rem;
}

.example-card h4 {
  margin: 0 0 0.75rem 0;
  color: var(--text-primary);
}

.example-card p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
  line-height: 1.6;
}

.communication-box {
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 2rem;
  margin-bottom: 2rem;
}

.comm-item {
  display: flex;
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.comm-item:last-child {
  margin-bottom: 0;
}

.comm-number {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  background-color: #ff4444;
  color: white;
  border-radius: 50%;
  font-weight: 700;
  flex-shrink: 0;
}

.comm-item h4 {
  margin: 0 0 0.5rem 0;
  color: var(--text-primary);
}

.comm-item p {
  margin: 0;
  color: var(--text-secondary);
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

  .examples-container {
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
    gap: 1rem;
    padding: 1rem;
  }

  .step-number {
    width: 40px;
    height: 40px;
    font-size: 1.2rem;
  }

  .examples-container {
    grid-template-columns: 1fr;
  }

  .communication-box {
    padding: 1.5rem;
  }

  .comm-item {
    gap: 1rem;
    margin-bottom: 1.5rem;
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
