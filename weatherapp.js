const apiKey = 'e823acb3279f2063030999143a3a4089'; // OpenWeatherMap API key
const CACHE_KEY = 'weatherData';
const CACHE_EXPIRY = 10 * 60 * 1000; // 10 minutes

async function getWeather() {
    const city = document.getElementById('city').value.trim() || 'Kathmandu';
    const weatherInfoElem = document.getElementById('weather-info');

    // Check if cached data exists and is still valid
    const cachedData = localStorage.getItem(CACHE_KEY);
    if (cachedData) {
        const { city: cachedCity, data, timestamp } = JSON.parse(cachedData);
        if (Date.now() - timestamp < CACHE_EXPIRY && cachedCity.toLowerCase() === city.toLowerCase()) {
            console.log('Using cached weather data');
            updateWeatherUI(data);
            return;
        }
    }

    // No valid cache, fetch fresh data
    try {
        weatherInfoElem.textContent = 'Fetching weather...';

        const apiUrl = `https://api.openweathermap.org/data/2.5/weather?q=${city}&appid=${apiKey}&units=metric`;

        const response = await fetch(apiUrl);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);

        const data = await response.json();
        if (!data || !data.main || !data.weather || !data.wind) {
            alert('Weather data is incomplete or missing.');
            return;
        }

        // Save new data in cache with timestamp
        localStorage.setItem(CACHE_KEY, JSON.stringify({ city, data, timestamp: Date.now() }));

        updateWeatherUI(data);
    } catch (error) {
        console.error('Error fetching weather data:', error);
        weatherInfoElem.textContent = `Error: ${error.message}. Please try again later.`;

        // If online fetch fails, try using cached data
        if (cachedData) {
            console.log('Using expired cache due to fetch error');
            updateWeatherUI(JSON.parse(cachedData).data);
        }
    }
}

// Function to update UI
function updateWeatherUI(data) {
    const temp = data.main.temp;
    const description = data.weather[0].description.toLowerCase();
    const humidity = data.main.humidity;
    const windSpeed = data.wind.speed;
    const weatherIconElem = document.getElementById('weather-icon');

    const icons = {
        clear: 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS1sy_bjcfOT25Z5aoeRhJoF2m4J6Y4gVZvpQ&s',
        wind: 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQYcyqZ2BBp2OOFvQSJD9aA9kNdyvLiCFogqw&s',
        rain: 'https://cdn-icons-png.flaticon.com/512/2060/2060872.png',
        default: 'https://openweathermap.org/img/wn/01d.png'
    };

    // Set weather icon
    weatherIconElem.src = icons[description.includes('clear') ? 'clear' : description.includes('wind') ? 'wind' : description.includes('rain') ? 'rain' : 'default'];
    weatherIconElem.alt = description.charAt(0).toUpperCase() + description.slice(1);

    document.getElementById('weather-info').textContent = description;
    document.getElementById('temp-div').textContent = `${temp}°C`;
    document.getElementById('humidity-value').textContent = humidity;
    document.getElementById('wind-value').textContent = windSpeed;
}

// Event Listeners
document.getElementById('search-btn').addEventListener('click', () => {
    localStorage.removeItem(CACHE_KEY); // Clear cache before fetching new city data
    getWeather();
});

document.addEventListener('DOMContentLoaded', getWeather);
