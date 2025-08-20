# Frontend - My Web App

This is the frontend component of the web application, built with vanilla JavaScript, HTML5, and CSS3.

## Structure

```
frontend/
├── index.html              # Main HTML file
├── assets/
│   ├── css/
│   │   └── style.css       # Main stylesheet
│   └── js/
│       ├── config.js       # Configuration settings
│       ├── api.js          # API service layer
│       └── app.js          # Main application logic
└── README.md               # This file
```

## Features

- **Responsive Design**: Mobile-friendly interface
- **Single Page Application**: Dynamic content loading without page refreshes
- **API Integration**: Communicates with backend API
- **Modern JavaScript**: ES6+ features and modular architecture
- **Clean UI**: Professional design with smooth animations

## Configuration

Update the backend API URL in `assets/js/config.js`:

```javascript
const CONFIG = {
    API_BASE_URL: 'http://localhost:8000/api', // Update this URL
    // ... other settings
};
```

## Development

1. **Local Development**: Use a local web server to serve the files
2. **Live Server**: Use VS Code Live Server extension or similar
3. **HTTP Server**: Use Python's built-in server: `python -m http.server 3000`

## API Endpoints Used

- `GET /api/items` - Get all items
- `POST /api/items` - Create new item
- `DELETE /api/items/{id}` - Delete item
- `GET /api/categories` - Get all categories

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## Deployment

1. Build/minify assets if needed
2. Upload to web server
3. Configure web server to serve `index.html` for all routes
4. Update API URL in config.js to point to production backend