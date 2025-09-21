<template>
  <div class="admin-dashboard-container">
    <h1>Admin Dashboard</h1>
    <p>Welcome, {{ user?.name }} ({{ user?.role.name }}).</p>

    <div class="proposals-management">
      <h2>Manage Proposals</h2>
      <div v-if="proposals.length === 0">
        <p>No proposals available for management.</p>
      </div>
      <div v-else class="proposal-list">
        <div v-for="proposal in proposals" :key="proposal.id || proposal.tempId" class="proposal-card">
          <h3>{{ proposal.title }}</h3>
          <p v-if="proposal.user"><strong>Speaker:</strong> {{ proposal.user.name }}</p>
          <p>{{ proposal.description }}</p>
          <div class="tags">
            <span v-for="tag in proposal.tags" :key="tag.id" class="tag">{{ tag.name }}</span>
          </div>
          <a v-if="proposal.file_path" :href="getFileUrl(proposal.file_path)" target="_blank">View File</a>

          <div class="status-management">
            <label :for="'status-' + proposal.id">Change Status:</label>
            <select
              :id="'status-' + proposal.id"
              v-model="proposal.status"
              @change="changeProposalStatus(proposal.id, proposal.status)"
              :disabled="!proposal.id"
            >
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script lang="ts">
import { defineComponent, ref, onMounted } from 'vue'
import axios from 'axios'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth' 

interface User {
  id: number
  name: string
  email: string
  role: { name: string }
}

interface Tag {
  id: number
  name: string
}

interface Reviewer {
  id: number;
  name: string;
}

interface Review {
  id: number
  reviewer_id: number
  proposal_id: number
  rating: number
  comment: string | null
  reviewer: Reviewer
}

interface Proposal {
  id: number
  user_id: number
  title: string
  description: string
  file_path: string | null
  status: string
  tags: Tag[]
  user: User
  reviews: Review[]
}

export default defineComponent({
  name: 'AdminDashboardView',
  setup() {
    const user = ref<User | null>(null)
    const proposals = ref<Proposal[]>([])
    const router = useRouter()
    const authStore = useAuthStore() 

    const getFileUrl = (filePath: string) => {
      return `${import.meta.env.VITE_API_BASE_URL.replace('/api', '')}/storage/${filePath}`
    }

    const fetchUserData = async () => {
      if (!authStore.isLoggedIn || !authStore.user) {
        router.push('/login')
        return
      }
      user.value = authStore.user
      if (user.value?.role.name !== 'Administrator') {
        router.push('/home')
      }
    }

    const fetchProposals = async () => {
      try {
        const token = localStorage.getItem('access_token')
        if (!token) {
          router.push('/login')
          return
        }
        const response = await axios.get(`${import.meta.env.VITE_API_BASE_URL}/proposals`)
        proposals.value = response.data.data || response.data 
      } catch (error) {
        console.error('Failed to fetch proposals:', error)
      }
    }

    const changeProposalStatus = async (proposalId: number, newStatus: string) => {
      if (!proposalId) {
        console.error("Attempted to change status for proposal with undefined ID.")
        alert("Error: Proposal ID is missing. Cannot update status.")
        return;
      }
      try {
        const token = localStorage.getItem('access_token')
        await axios.patch(`${import.meta.env.VITE_API_BASE_URL}/proposals/${proposalId}/status`, { status: newStatus })
        alert('Proposal status updated successfully!')
      } catch (error) {
        alert('Failed to update proposal status.')
      }
    }

    onMounted(async () => {
      await fetchUserData()
      await fetchProposals()
    })

    return {
      user,
      proposals,
      changeProposalStatus,
      getFileUrl
    }
  }
})
</script>

<style scoped>
.admin-dashboard-container {
  max-width: 900px;
  margin: 50px auto;
  padding: 20px;
  background-color: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

h1, h2 {
  text-align: center;
  color: #333;
  margin-bottom: 20px;
}

p {
  text-align: center;
  color: #666;
}

.proposals-management {
  margin-top: 30px;
}

.proposal-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
}

.proposal-card {
  background-color: #f0f0f0;
  padding: 15px;
  border-radius: 8px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.proposal-card h3 {
  margin-top: 0;
  color: #333;
}

.proposal-card p {
  text-align: left;
  font-size: 0.9em;
  color: #555;
}

.tags {
  margin-top: 10px;
  margin-bottom: 10px;
}

.tag {
  display: inline-block;
  background-color: #e2e8f0;
  color: #4a5568;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 0.8em;
  margin-right: 5px;
  margin-bottom: 5px;
}

.status-management {
  margin-top: 15px;
  padding-top: 15px;
  border-top: 1px solid #e0e0e0;
}

.status-management label {
  display: block;
  margin-bottom: 5px;
  font-weight: bold;
}

.status-management select {
  width: 100%;
  padding: 8px;
  border: 1px solid #ddd;
  border-radius: 4px;
  box-sizing: border-box;
}

@media (max-width: 768px) {
  .admin-dashboard-container {
    margin: 20px;
    padding: 15px;
  }

  .proposal-list {
    grid-template-columns: 1fr;
  }

  .proposals-management {
    padding: 15px 0;
  }
}
</style>
