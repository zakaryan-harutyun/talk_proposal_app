<template>
  <div class="speaker-dashboard-container">
    <h1>Speaker Dashboard</h1>
    <p v-if="authStore.user">Welcome, {{ authStore.user.name }} ({{ authStore.user.role.name }}).</p>

    <div class="proposal-submission-form">
      <h2>Submit a New Talk Proposal</h2>
      <form @submit.prevent="submitProposal">
        <div class="form-group">
          <label for="proposal-title">Title:</label>
          <input type="text" id="proposal-title" v-model="newProposal.title" required />
          <p v-if="proposalErrors.title" class="error-message">{{ proposalErrors.title[0] }}</p>
        </div>
        <div class="form-group">
          <label for="proposal-description">Description:</label>
          <textarea id="proposal-description" v-model="newProposal.description" required></textarea>
          <p v-if="proposalErrors.description" class="error-message">{{ proposalErrors.description[0] }}</p>
        </div>
        <div class="form-group">
          <label for="proposal-tags">Tags (comma-separated):</label>
          <input type="text" id="proposal-tags" v-model="newProposal.tags" />
          <p v-if="proposalErrors.tags" class="error-message">{{ proposalErrors.tags[0] }}</p>
        </div>
        <div class="form-group">
          <label for="proposal-file">Attach PDF File (max 4MB):</label>
          <input type="file" id="proposal-file" @change="handleFileUpload" accept="application/pdf" />
          <p v-if="proposalErrors.file" class="error-message">{{ proposalErrors.file[0] }}</p>
        </div>
        <p v-if="proposalErrors.general" class="error-message">{{ proposalErrors.general }}</p>
        <button type="submit">Submit Proposal</button>
      </form>
    </div>

    <div class="my-proposals">
      <h2>My Proposals</h2>
      <div v-if="proposals.length === 0">
        <p>You haven't submitted any proposals yet.</p>
      </div>
      <div v-else class="proposal-list">
        <div v-for="proposal in proposals" :key="proposal.id" class="proposal-card">
          <h3>{{ proposal.title }}</h3>
          <p><strong>Status:</strong> {{ proposal.status }}</p>
          <p>{{ proposal.description }}</p>
          <div class="tags">
            <span v-for="tag in proposal.tags" :key="tag.id" class="tag">{{ tag.name }}</span>
          </div>
          <a v-if="proposal.file_path" :href="getFileUrl(proposal.file_path)" target="_blank">View File</a>

        </div>
      </div>
    </div>
  </div>
</template>

<script lang="ts">
import { defineComponent, ref, onMounted, reactive } from 'vue'
import axios from 'axios'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

interface User {
  id: number
  name: string
  email: string
  role: { name: string }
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
}

interface Tag {
  id: number
  name: string
}

export default defineComponent({
  name: 'SpeakerDashboardView',
  setup() {
    const user = ref<User | null>(null)
    const proposals = ref<Proposal[]>([])
    
    const getFileUrl = (filePath: string) => {
      return `${import.meta.env.VITE_API_BASE_URL.replace('/api', '')}/storage/${filePath}`
    }
    
    const newProposal = reactive({
      title: '',
      description: '',
      tags: '',
      file: null as File | null
    })
    const proposalErrors = reactive<{ [key: string]: string[] | string }>({}) 
    const router = useRouter()
    const authStore = useAuthStore()

    const fetchUserData = async () => {
      if (!authStore.isLoggedIn || !authStore.user) {
        router.push('/login')
        return
      }
      user.value = authStore.user
      if (user.value?.role.name !== 'Speaker') {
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

    const handleFileUpload = (event: Event) => {
      const target = event.target as HTMLInputElement
      if (target.files && target.files.length > 0) {
        newProposal.file = target.files[0]
      }
    }

    const submitProposal = async () => {

      for (const key in proposalErrors) {
        delete proposalErrors[key];
      }
      proposalErrors.general = ''

      try {
        const token = localStorage.getItem('access_token')
        if (!token) {
          router.push('/login')
          return
        }

        const formData = new FormData()
        formData.append('title', newProposal.title)
        formData.append('description', newProposal.description)
        if (newProposal.tags) {
          newProposal.tags.split(',').forEach((tag) => {
            formData.append('tags[]', tag.trim())
          })
        }
        if (newProposal.file) {
          formData.append('file', newProposal.file)
        }

        await axios.post(`${import.meta.env.VITE_API_BASE_URL}/proposals`, formData, {
          headers: {
            Authorization: `Bearer ${token}`,
            'Content-Type': 'multipart/form-data'
          }
        })
        alert('Proposal submitted successfully!')
        newProposal.title = '';
        newProposal.description = '';
        newProposal.tags = '';
        newProposal.file = null;
 
        const fileInput = document.getElementById('proposal-file') as HTMLInputElement;
        if (fileInput) {
          fileInput.value = '';
        }
        await fetchProposals()
      } catch (error: any) {
        console.error('Proposal submission failed:', error)
        if (error.response && error.response.status === 422) {
          const errors = error.response.data.errors
          for (const key in errors) {
            if (errors.hasOwnProperty(key)) {
              proposalErrors[key] = errors[key]
            }
          }
        } else if (error.response && error.response.data.message) {
          proposalErrors.general = error.response.data.message
        } else {
          proposalErrors.general = 'An unexpected error occurred.'
        }
      }
    }

    onMounted(async () => {
      await fetchUserData()
      await fetchProposals()
    })

    return {
      user: authStore.user,
      authStore, 
      proposals,
      newProposal,
      proposalErrors,
      handleFileUpload,
      submitProposal,
      getFileUrl
    }
  }
})
</script>

<style scoped>
.speaker-dashboard-container {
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

.proposal-submission-form {
  margin-top: 30px;
  padding: 20px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  background-color: #f9f9f9;
}

.form-group {
  margin-bottom: 15px;
}

label {
  display: block;
  margin-bottom: 5px;
  font-weight: bold;
}

input[type="text"],
textarea,
input[type="file"] {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  box-sizing: border-box;
}

textarea {
  resize: vertical;
  min-height: 80px;
}

button {
  width: 100%;
  padding: 10px;
  background-color: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 16px;
}

button:hover {
  background-color: #0056b3;
}

.my-proposals {
  margin-top: 40px;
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

@media (max-width: 768px) {
  .speaker-dashboard-container {
    margin: 20px;
    padding: 15px;
  }

  .proposal-list {
    grid-template-columns: 1fr;
  }

  .proposal-submission-form,
  .my-proposals {
    padding: 15px;
  }
}

.error-message {
  color: red;
  font-size: 0.85em;
  margin-top: 5px;
}
</style>
