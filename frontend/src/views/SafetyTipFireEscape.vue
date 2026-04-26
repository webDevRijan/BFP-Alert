<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Fire Escape"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="detail-container">
          <div class="hero-section">
            <div class="hero-icon">
              <Navigation size="64" />
            </div>
            <h2>Know Your Escape Routes</h2>
            <p>
              Plan multiple ways out of every room to ensure quick evacuation
            </p>
          </div>

          <div class="content-section">
            <h3>Why Multiple Exit Routes Matter</h3>
            <p>
              During a fire, smoke and flames may block primary exits. Having at
              least two ways out of every room ensures that you always have an
              escape route. Knowing these routes ahead of time means you can
              evacuate quickly without hesitation.
            </p>

            <h3 style="margin-top: 2rem">Planning Your Escape Routes</h3>

            <div class="criteria-container">
              <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                  <h4>Map Your Home</h4>
                  <p>Create a floor plan showing all rooms and exits:</p>
                  <ul>
                    <li>Draw all doors and windows</li>
                    <li>Mark primary exits (doors)</li>
                    <li>Mark alternate exits (windows, back doors)</li>
                    <li>Show hallways and corridors</li>
                    <li>Identify problem areas where exits may be blocked</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                  <h4>Identify Primary Exits</h4>
                  <p>Every room should have a primary exit:</p>
                  <ul>
                    <li>Bedrooms: Main door or window</li>
                    <li>Living areas: Doorway to hallway</li>
                    <li>Kitchen: Doorway to hallway</li>
                    <li>Basement: Stairs to upper level</li>
                    <li>Attic: Stairs to lower level</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                  <h4>Plan Secondary Exits</h4>
                  <p>Identify backup exits for each room:</p>
                  <ul>
                    <li>Bedroom: Window to outside</li>
                    <li>Living room: Side window or door</li>
                    <li>Kitchen: Window or back door</li>
                    <li>Basement: Window well or emergency exit</li>
                    <li>Upper floors: Escape ladder from windows</li>
                  </ul>
                </div>
              </div>

              <div class="step">
                <div class="step-number">4</div>
                <div class="step-content">
                  <h4>Consider Special Situations</h4>
                  <p>Plan for different scenarios:</p>
                  <ul>
                    <li>Fire in kitchen: Evacuate through other rooms</li>
                    <li>
                      Fire blocking staircase: Use windows or alternate stairs
                    </li>
                    <li>Smoke in hallway: Evacuate through windows</li>
                    <li>Fire near bedroom: Can you open the window?</li>
                    <li>Children unable to reach exits: Safe alternatives?</li>
                  </ul>
                </div>
              </div>
            </div>

            <h3 style="margin-top: 2rem">Room-by-Room Escape Plan</h3>

            <div class="rooms-container">
              <div class="room-card">
                <div class="room-icon">
                  <Bed size="32" />
                </div>
                <h4>Bedrooms</h4>
                <div class="exits">
                  <p><strong>Primary:</strong> Bedroom door</p>
                  <p><strong>Secondary:</strong> Window with escape ladder</p>
                </div>
                <div class="tips-room">
                  <p>✓ Keep escape ladder under bed</p>
                  <p>✓ Practice using the ladder</p>
                  <p>✓ Make sure windows open easily</p>
                </div>
              </div>

              <div class="room-card">
                <div class="room-icon">
                  <Sofa size="32" />
                </div>
                <h4>Living Area</h4>
                <div class="exits">
                  <p><strong>Primary:</strong> Front door</p>
                  <p><strong>Secondary:</strong> Rear exit or window</p>
                </div>
                <div class="tips-room">
                  <p>✓ Keep exits clear of furniture</p>
                  <p>✓ Know the path to door</p>
                  <p>✓ Ensure door locks are operable</p>
                </div>
              </div>

              <div class="room-card">
                <div class="room-icon">
                  <UtensilsCrossed size="32" />
                </div>
                <h4>Kitchen</h4>
                <div class="exits">
                  <p><strong>Primary:</strong> Main kitchen door</p>
                  <p><strong>Secondary:</strong> Back door or window</p>
                </div>
                <div class="tips-room">
                  <p>✓ Keep back exit accessible</p>
                  <p>✓ Know alternate route if fire blocks entry</p>
                  <p>✓ Turn off stove in emergency</p>
                </div>
              </div>

              <div class="room-card">
                <div class="room-icon">
                  <Building2 size="32" />
                </div>
                <h4>Basement/Attic</h4>
                <div class="exits">
                  <p><strong>Primary:</strong> Stairs to main level</p>
                  <p><strong>Secondary:</strong> Window or emergency exit</p>
                </div>
                <div class="tips-room">
                  <p>✓ Know main staircase location</p>
                  <p>✓ Have backup exit planned</p>
                  <p>✓ Keep escape path clear</p>
                </div>
              </div>
            </div>

            <h3 style="margin-top: 2rem">Escape Route Best Practices</h3>

            <div class="practice-container">
              <div class="practice-item">
                <div class="practice-number">1</div>
                <h4>Keep Exits Clear</h4>
                <p>
                  Don't block windows or doors with furniture, boxes, or
                  decorations. Exits should always be accessible and
                  unobstructed.
                </p>
              </div>

              <div class="practice-item">
                <div class="practice-number">2</div>
                <h4>Maintain Door Locks</h4>
                <p>
                  Ensure all exit doors lock and unlock easily. Practice opening
                  doors quickly. Consider deadbolts that can be opened from
                  inside without a key.
                </p>
              </div>

              <div class="practice-item">
                <div class="practice-number">3</div>
                <h4>Window Safety</h4>
                <p>
                  Keep windows able to open easily. Install and maintain window
                  locks. Consider escape ladders for upper floor bedrooms. Clean
                  tracks regularly.
                </p>
              </div>

              <div class="practice-item">
                <div class="practice-number">4</div>
                <h4>Hallway Safety</h4>
                <p>
                  Keep hallways and corridors clear and dimly lit. Remove
                  tripping hazards. Consider glow-in-the-dark signs to mark
                  exits. Keep handrails accessible.
                </p>
              </div>

              <div class="practice-item">
                <div class="practice-number">5</div>
                <h4>Know Your Home</h4>
                <p>
                  Be familiar with layout even in darkness. Practice evacuating
                  with eyes closed (simulating smoke). Know exact location of
                  all exits and windows.
                </p>
              </div>

              <div class="practice-item">
                <div class="practice-number">6</div>
                <h4>Practice Regularly</h4>
                <p>
                  Conduct evacuation drills twice a year. Practice using windows
                  and escape ladders. Time your evacuation to ensure everyone
                  exits safely.
                </p>
              </div>
            </div>

            <div class="tips-box">
              <h3>Important Safety Rules</h3>
              <div class="tips-list">
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>
                    GET OUT immediately - DO NOT stop for pets or belongings
                  </p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>CRAWL under smoke to reach breathable air</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>FEEL doors before opening - if hot, use alternate exit</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>CLOSE doors behind you to slow fire spread</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>CALL 911 from outside - NEVER go back inside</p>
                </div>
                <div class="tip-item">
                  <CheckCircle size="20" />
                  <p>MEET at designated location to account for everyone</p>
                </div>
              </div>
            </div>

            <div class="visual-guide">
              <h3>Evacuation Drill Checklist</h3>
              <div class="checklist">
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Home floor plan drawn with exits marked</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Two exits identified from each room</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>All doors and windows open easily</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Exit paths kept clear at all times</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Escape ladders installed where needed</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Family drills practiced twice yearly</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>All family members know escape routes</span>
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" />
                  <span>Meeting place designated outside</span>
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
  Navigation,
  ChevronLeft,
  CheckCircle,
  Bed,
  Sofa,
  UtensilsCrossed,
  Building2,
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

.rooms-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.room-card {
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 1.5rem;
}

.room-icon {
  display: flex;
  justify-content: center;
  color: #ff4444;
  margin-bottom: 1rem;
}

.room-card h4 {
  margin: 0 0 1rem 0;
  text-align: center;
  color: var(--text-primary);
  font-weight: 600;
}

.exits {
  margin-bottom: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--border-light);
}

.exits p {
  margin: 0.5rem 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
}

.tips-room {
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.tips-room p {
  margin: 0.4rem 0;
}

.practice-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.practice-item {
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 1.5rem;
}

.practice-number {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 35px;
  height: 35px;
  background-color: #ff4444;
  color: white;
  border-radius: 50%;
  font-weight: 700;
  margin-bottom: 0.75rem;
  font-size: 1.1rem;
}

.practice-item h4 {
  margin: 0 0 0.75rem 0;
  color: var(--text-primary);
}

.practice-item p {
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

  .rooms-container {
    grid-template-columns: repeat(2, 1fr);
  }

  .practice-container {
    grid-template-columns: 1fr;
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

  .rooms-container {
    grid-template-columns: 1fr;
  }

  .practice-item {
    padding: 1rem;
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
