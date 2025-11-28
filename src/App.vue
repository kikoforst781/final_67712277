<template>
  <div id="app">
    <router-view/>
  </div>
</template>

<script>
export default {
  name: 'App'
}
</script>

<style>
body {
  background-color: #f8f9fa;
  margin: 0;
  padding: 0;
}

#app {
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
}

.navbar {
  box-shadow: 0 2px 4px rgba(0,0,0,.1);
}

.card {
  box-shadow: 0 0 10px rgba(0,0,0,.1);
  transition: transform 0.2s;
}

.card:hover {
  transform: translateY(-5px);
}

.employee-image {
  width: 100%;
  height: 200px;
  object-fit: cover;
}

.table-image {
  width: 60px;
  height: 60px;
  object-fit: cover;
  border-radius: 5px;
}
</style>