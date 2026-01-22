<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pakistan Energy & Climate Insights – FY 2023–24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#2563eb',
                        secondary: '#10b981',
                        accent: '#f59e0b',
                        dark: '#1e293b',
                        light: '#f8fafc',
                        solar: '#fbbf24',
                        wind: '#0ea5e9',
                        demand: '#6366f1'
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            min-height: 100vh;
        }
        
        .card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-radius: 12px;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .kpi-card {
            background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
            border-left: 4px solid #2563eb;
        }
        
        .forecast-btn {
            transition: all 0.3s ease;
        }
        
        .forecast-btn:hover {
            background-color: #1e40af;
        }
        
        .slider {
            -webkit-appearance: none;
            width: 100%;
            height: 8px;
            border-radius: 5px;
            background: #d1d5db;
            outline: none;
        }
        
        .slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #2563eb;
            cursor: pointer;
        }
        
        .slider::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #2563eb;
            cursor: pointer;
        }
        
        .toggle-btn {
            transition: all 0.3s ease;
        }
        
        .toggle-btn.active {
            background-color: #2563eb;
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background-color: white;
            padding: 2rem;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .file-input-wrapper {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: -9999px;
        }
        
        .file-input-label {
            display: block;
            padding: 0.75rem 1rem;
            background-color: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-input-label:hover {
            background-color: #e2e8f0;
            border-color: #94a3b8;
        }
        
        .file-name {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: #64748b;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header Section -->
    <header class="bg-green-700 shadow-md">
        <div class="container mx-auto px-4 py-4">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between">
                
                <!-- Logo + Title -->
                <div class="flex items-center space-x-3 mb-4 md:mb-0">
                    <!-- Logo -->
                    <img src="logo.png" alt="Logo" class="h-10 w-10 rounded-full border-2 border-white shadow-md">
                    
                    <!-- Title -->
                    <div>
                        <h1 class="text-2xl font-bold text-white">Pakistan Energy & Climate Insights – FY 2023–24</h1>
                        <p class="text-sm text-gray-100">Forecasted demand, renewable integration, and carbon impact for Pakistan's energy system</p>
                    </div>
                </div>
                
                <!-- Dropdowns + Button -->
                <div class="flex flex-col md:flex-row space-y-2 md:space-y-0 md:space-x-4 w-full md:w-auto">
              <div class="flex flex-col md:flex-row space-y-2 md:space-y-0 md:space-x-4 w-full md:w-auto">
                  <div class="flex space-x-2 items-end"> <!-- align all at bottom -->
                    
                    <!-- First Dropdown -->
                    <div class="flex flex-col justify-end"> <!-- keeps height equal -->
                      <select class="px-3 py-2 border border-white rounded-lg focus:ring-green-300 focus:border-green-300 text-sm bg-green-800 text-white">
                        <option>FY 2024-25</option>
                        <option>FY 2023-24</option>
                        <option>FY 2022-23</option>
                        <option>FY 2021-22</option>
                      </select>
                    </div>
                
                    <!-- Emission Factor Dropdown with Label -->
                    <div class="flex flex-col">
                        <div class='flex w-100 justify-center'>
                            <label for="emissiondd" class="text-xs font-semibold text-gray-700 mb-1 text-white">Emission Factor</label>
                        </div>
                      <select id="emissiondd" onchange="updateemission()" 
                        class="px-3 py-2 border border-white rounded-lg focus:ring-green-300 focus:border-green-300 text-sm bg-green-800 text-white">
                        <option value="0.45">0.45 kg CO₂/kWh</option>
                        <option value="0.50">0.50 kg CO₂/kWh</option>
                        <option value="0.55">0.55 kg CO₂/kWh</option>
                      </select>
                    </div>
                
                  </div>
                
                  <!-- Forecast Button (aligned with dropdowns) -->
                  <div class="flex flex-col justify-end"> 
                    <button id="forecast-btn" 
                      class="forecast-btn bg-white text-green-700 px-4 py-2 rounded-lg  font-medium flex items-center hover:bg-green-100">
                      <i class="fas fa-chart-line mr-2"></i> Forecast
                    </button>
                  </div>
                </div>


            </div>
        </div>
    </header>



    <main class="container mx-auto px-4 py-8">
        <!-- KPI Cards -->
        <section class="mb-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-6">
                <div class="kpi-card rounded-xl shadow-md p-4 card">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark">Peak Day Energy</h3>
                        <i class="fas fa-bolt text-accent"></i>
                    </div>
                    <p class="text-2xl font-bold text-dark mt-2" id='peakdemandcard'>0 <span class="text-sm">MWh</span></p>
                </div>
                
                <div class="kpi-card rounded-xl shadow-md p-4 card">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark">Total Demand</h3>
                        <i class="fas fa-chart-line text-primary"></i>
                    </div>
                    <p class="text-2xl font-bold text-dark mt-2" id='totaldemandcard'>0 <span class="text-sm">MWh</span></p>
                    <p class="text-xs text-gray-500 mt-1">Annual consumption</p>
                </div>
                
                <div class="kpi-card rounded-xl shadow-md p-4 card">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark">Renewable Share</h3>
                        <i class="fas fa-leaf text-secondary"></i>
                    </div>
                    <p class="text-2xl font-bold text-dark mt-2" id=renewablepct>0 <span class="text-sm">%</span></p>
                    <p class="text-xs text-gray-500 mt-1">Solar + Wind</p>
                </div>
                
                <div class="kpi-card rounded-xl shadow-md p-4 card">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark">CO₂ Avoided</h3>
                        <i class="fas fa-cloud text-green-500"></i>
                    </div>
                    <p class="text-2xl font-bold text-dark mt-2" id='coavoidedcard'>0 <span class="text-sm">Mt</span></p>
                    <p class="text-xs text-gray-500 mt-1">After Reducing Gross Demand</p>
                </div>
                
                <div class="kpi-card rounded-xl shadow-md p-4 card">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark">CO₂ Reduction</h3>
                        <i class="fas fa-minus-circle text-red-500"></i>
                    </div>
                    <p class="text-2xl font-bold text-dark mt-2" id='coreductioncard'>0 <span class="text-sm">%</span></p>
                    <p class="text-xs text-gray-500 mt-1">This Year</p>
                </div>
                
                
                <div class="kpi-card rounded-xl shadow-md p-4 card">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark">Renewable Optimizer Accuracy</h3>
                        <i class="fas fa-bullseye text-blue-500"></i>

                    </div>
                    <p class="text-2xl font-bold text-dark mt-2" id='accuracycardtxt'>0 <span class="text-sm">%</span></p>
                </div>
                
            </div>
        </section>
        
        <!-- Time-Series View -->
        <section class="mb-8">
            <div class="bg-white rounded-xl shadow-md p-6 card">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-dark">Energy Demand & Renewables</h2>
                    <div class="flex space-x-2 mt-2 md:mt-0">
                        <button class="px-3 py-1 bg-gray-200 text-gray-700 rounded-lg text-sm font-medium" onclick='openEnergyModal()'>Upload Files</button>
                        <button class="toggle-btn active px-3 py-1 bg-gray-200 text-gray-700 rounded-lg text-sm font-medium" onclick='renderChartdaily()'>Daily</button>
                        <button class="toggle-btn px-3 py-1 bg-gray-200 text-gray-700 rounded-lg text-sm font-medium" onclick='renderChartmonthly()'>Monthly</button>
                        <button class="toggle-btn px-3 py-1 bg-gray-200 text-white bg-red-700 rounded-lg text-sm font-medium" onclick='emptyFolder("output/energy")'>Reset</button>
                        
                    </div>
                </div>
                
                <div class="h-96">
                    <canvas id="timeSeriesChart"></canvas>
                </div>
            </div>
        </section>
        
        <!-- Monthly Trends -->
        <section class="mb-8">
            <div class="bg-white rounded-xl shadow-md p-6 card">
                <h2 class="text-xl font-bold text-dark mb-6" id='montrendstitle'>Daily Energy Trends And Renewable Share</h2>
                
                <div class="h-96">
                    <canvas id="monthlyTrendsChart"></canvas>
                </div>
            </div>
        </section>
        
        <!-- Carbon Insights -->
        <section class="mb-8">
            <h2 class="text-xl font-bold text-dark mb-4">Carbon Insights</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-green-50 rounded-xl shadow-md p-6 card lg:col-span-1 flex items-center justify-center text-center">
                    <div class="animate-blink">
                        <h3 class="text-3xl font-semibold text-dark mb-2">Total CO₂ Avoided</h3>
                        <p class="text-5xl font-bold text-green-700" id='coavoidedcard2'>
                            0 <span class="text-xl">Mt</span>
                        </p>
                        <span class="inline-block px-3 py-1 bg-green-200 text-green-800 rounded-full text-lg font-medium mt-2" id='reductiontxtins'>
                            0% reduction
                        </span>
                    </div>
                </div>
                
                <style>
                @keyframes blink {
                  50% {
                    opacity: 0.4;
                  }
                }
                .animate-blink {
                  animation: blink 1.5s infinite;
                }
                </style>

                
                <div class="bg-white rounded-xl shadow-md p-6 card lg:col-span-1">
                    <h3 class="text-lg font-semibold text-dark mb-4">ENERGY MIX (APPROX) FOR PAKISTAN AS PER INTERNATIONAL REPORTS</h3>
                    <div class="h-64">
                        <canvas id="energyMixChart"></canvas>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-md p-6 card lg:col-span-1">
                    <h3 class="text-lg font-semibold text-dark mb-4">Avoided CO₂ by Month</h3>
                    <div class="h-64">
                        <canvas id="avoidedCo2Chart"></canvas>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Scenario Simulator -->
        <section class="mb-8">
            <div class="bg-white rounded-xl shadow-md p-6 card">
                <h2 class="text-xl font-bold text-dark mb-6">Scenario Simulator</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <div class="mb-6">
                            <div class="flex justify-between items-center mb-2">
                                <label class="text-sm font-medium text-gray-700">Solar Capacity</label>
                                <span class="text-lg font-bold text-solar" id="solar-value">5.0 GW</span>
                            </div>
                            <input type="range" min="0" max="10" step="0.1" value="5" class="slider" id="solar-slider">
                            <div class="flex justify-between text-xs text-gray-500 mt-1">
                                <span>0 GW</span>
                                <span>10 GW</span>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <div class="flex justify-between items-center mb-2">
                                <label class="text-sm font-medium text-gray-700">Wind Capacity</label>
                                <span class="text-lg font-bold text-wind" id="wind-value">1.8 GW</span>
                            </div>
                            <input type="range" min="0" max="5" step="0.1" value="1.8" class="slider" id="wind-slider">
                            <div class="flex justify-between text-xs text-gray-500 mt-1">
                                <span>0 GW</span>
                                <span>5 GW</span>
                            </div>
                        </div>
                        <div class='flex gap-2 mb-5'>
                             <input type="number" id="solar-input" placeholder="Increase Solar %"
                            class="w-full border border-gray-300 rounded p-2 text-sm" min="0" onchange='increasescenerio(0)'>
                            <input type="number" id="wind-input" placeholder="Increase Wind %"
                                class="w-full border border-gray-300 rounded p-2 text-sm" min="0" onchange='increasescenerio(1)'>
                            <input type="number" id="both-input" placeholder="Increase Both %"
                                class="w-full border border-gray-300 rounded p-2 text-sm" min="0" onchange='increasescenerio(2)'>
                                <button class="bg-gray-600 text-white px-6 py-2 rounded-lg font-medium" id="baselinebtn" onclick='increasescenerio(3)'>
                                    Baseline
                                </button>
                        </div>
                        <button class="bg-primary text-white px-6 py-2 rounded-lg font-medium" id='recalculatebtn' onclick='recalculatefun()'>
                            Recalculate Scenario
                        </button>
                    </div>
                    
                    <div class="bg-blue-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-dark mb-4">Scenario Impact</h3>
                    
                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span class="text-sm text-gray-700">Renewable Share</span>
                                    <span class="text-sm font-bold text-dark" id="renewable-share-value">0%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-secondary h-2.5 rounded-full" id="renewable-share-bar" style="width: 0%"></div>
                                </div>
                            </div>
                    
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span class="text-sm text-gray-700">CO₂ Reduction</span>
                                    <span class="text-sm font-bold text-dark" id="co2-reduction-value">0%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-green-500 h-2.5 rounded-full" id="co2-reduction-bar" style="width: 0%"></div>
                                </div>
                            </div>
                    
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span class="text-sm text-gray-700">Peak Demand Reduction</span>
                                    <span class="text-sm font-bold text-dark bg-[#FFFF00]" id="peak-demand-value">0 MW</span>
                                </div>
                                
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>
    </main>
    
    <!-- Footer -->
    <footer class="bg-dark text-white py-8">
        <div class="container mx-auto px-4">
            <div class="text-center">
                <p class="text-gray-400 mb-2">Data from NEPRA & NASA POWER API (processed in Prophet model)</p>
                <p class="text-gray-400">Team EnergyVision • Hackathon Project 2025</p>
            </div>
        </div>
    </footer>

    <!-- Forecast Modal -->
    <div id="forecast-modal" class="modal">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-dark">Upload Forecast Data</h2>
                <button id="close-modal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="forecast-form">
                <div class="file-input-wrapper">
                    <label for="demand-file" class="file-input-label">
                        <i class="fas fa-file-csv text-2xl mb-2 text-primary"></i>
                        <p class="font-medium">Upload Electricity Demand File (CSV)</p>
                        <p class="text-sm text-gray-500 mt-1">Click to browse or drag and drop</p>
                    </label>
                    <input type="file" id="demand-file" accept=".csv">
                    <div id="demand-file-name" class="file-name"></div>
                </div>
                
                
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Forecast Period</label>
                    <select id='forecaste_file' class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary">
                        <option>Daily</option>
                        <option>Monthly</option>
                    </select>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <button type="button" id="cancel-btn" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg font-medium">Cancel</button>
                    <button type="button" id='forecastesavebtn' onclick='savefile()' class="px-4 py-2 bg-primary text-white rounded-lg font-medium">Save</button>
                </div>
            </form>
        </div>
    </div>
    
    
    <!-- Energy Demand & Renewables Modal -->
    <div id="energy-modal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="modal-overlay absolute inset-0 bg-black opacity-50"></div>
        
        <div class="modal-container relative min-h-screen flex items-center justify-center p-4">
            <div class="modal-content bg-white rounded-lg shadow-xl w-full max-w-3xl mx-auto">
                <div class="flex justify-between items-center p-6">
                    <h2 class="text-xl font-bold text-gray-800">Energy Demand & Renewables</h2>
                    <button id="close-energy-modal" class="text-gray-500 hover:text-gray-700 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="energy-form" class="pt-6">
                    <div class='flex gap-3'>
                        <!-- CSV Uploader 1 -->
                        <div class="file-input-wrapper mb-6 w-full">
                            <label for="demand-file" class="file-input-label flex flex-col items-center justify-center p-6 border-2 border-dashed border-gray-300 rounded-lg cursor-pointer hover:border-primary transition-colors">
                                <i class="fas fa-file-csv text-2xl mb-2 text-primary"></i>
                                <p class="font-medium text-gray-700">Upload Daily Electricity Demand (CSV)</p>
                                <p class="text-sm text-gray-500 mt-1">Click to browse or drag and drop</p>
                            </label>
                            <input type="file" id="demand-file" accept=".csv" class="hidden">
                            <div id="demand-file-name-main" class="file-name text-sm text-gray-600 mt-2"></div>
                        </div>
                        
                        <!-- CSV Uploader 2 -->
                        <div class="file-input-wrapper mb-6 w-full">
                            <label for="renewables-file" class="file-input-label flex flex-col items-center justify-center p-6 border-2 border-dashed border-gray-300 rounded-lg cursor-pointer hover:border-primary transition-colors">
                                <i class="fas fa-file-csv text-2xl mb-2 text-primary"></i>
                                <p class="font-medium text-gray-700">Upload Monthly Electricity Demand (CSV)</p>
                                <p class="text-sm text-gray-500 mt-1">Click to browse or drag and drop</p>
                            </label>
                            <input type="file" id="renewables-file" accept=".csv" class="hidden">
                            <div id="renewables-file-name" class="file-name text-sm text-gray-600 mt-2"></div>
                        </div>
                    </div>
                    
                    <!-- CSV Uploader 3 -->
                    <div class="file-input-wrapper mb-6">
                        <label for="energy-file" class="file-input-label flex flex-col items-center justify-center p-6 border-2 border-dashed border-gray-300 rounded-lg cursor-pointer hover:border-primary transition-colors">
                            <i class="fas fa-file-csv text-2xl mb-2 text-primary"></i>
                            <p class="font-medium text-gray-700">Upload Renewable Energy Share (CSV)</p>
                            <p class="text-sm text-gray-500 mt-1">Click to browse or drag and drop</p>
                        </label>
                        <input type="file" id="energy-file" accept=".csv" class="hidden">
                        <div id="energy-file-name" class="file-name text-sm text-gray-600 mt-2"></div>
                    </div>
                    
                    <div class="flex justify-end space-x-4 pt-4">
                        <button type="button" id="cancel-energy-btn" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors">Cancel</button>
                        <button type="button" id="save-energy-btn" class="px-4 py-2 bg-primary text-white rounded-lg font-medium hover:bg-primary-dark transition-colors">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    
    <!-- Result Modal For Forecast-->
    <div id="simpleModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
      <div class="bg-white rounded-lg shadow-lg p-6 w-[800px] max-w-[90%]">
        
        <!-- Title -->
        <h3 class="text-xl font-semibold text-gray-800 mb-4">Image Preview</h3>
        
        <!-- Image -->
        <div class="flex justify-center mb-4">
          <img src="" alt="Preview" class="max-h-[600px] max-w-full rounded border">
        </div>
        
        <!-- Buttons -->
        <div class="flex justify-center gap-3">
          <button onclick="" 
                  class="px-5 py-2 bg-primary text-white rounded-lg">
            Download
          </button>
          <button onclick="closeSimpleModal()" 
                  class="px-5 py-2 bg-gray-500 text-white rounded-lg">
            Close
          </button>
        </div>
      </div>
    </div>

    
    <!-- jQuery (latest version from official CDN) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/papaparse@5.3.2/papaparse.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    
    
    
    function increasescenerio(value)
    {
        if(value == 0)
        {
            
            const solarinput = Number(document.getElementById('solar-input').value) / 100;
            const sliderValue = Number(document.getElementById('solar-slider').value);
            const increase = sliderValue * solarinput;
            const final =  Number(sliderValue) + Number(increase.toFixed(1));
            document.getElementById('solar-slider').value = final;
            document.getElementById('solar-value').innerHTML = final + 'GW';
        }
        else if(value == 1)
        {
            const solarinput = Number(document.getElementById('wind-input').value) / 100;
            const sliderValue = Number(document.getElementById('wind-slider').value);
            const increase = sliderValue * solarinput;
            const final =  Number(sliderValue) + Number(increase.toFixed(1));
            document.getElementById('wind-slider').value = final;
            document.getElementById('wind-value').innerHTML = final + 'GW';
        }
        else if(value == 2)
        {
            
            const input = Number(document.getElementById('both-input').value) / 100;
            const sliderValue = Number(document.getElementById('solar-slider').value);
            const increase = sliderValue * input;
            const final =  Number(sliderValue) + Number(increase.toFixed(1));
            document.getElementById('solar-slider').value = final;
            document.getElementById('solar-value').innerHTML = final + 'GW';
            
            
            const sliderValuewind = Number(document.getElementById('wind-slider').value);
            const increasewind = sliderValuewind * input;
            const finalwind =  Number(sliderValuewind) + Number(increasewind.toFixed(1));
            document.getElementById('wind-slider').value = finalwind;
            document.getElementById('wind-value').innerHTML = finalwind + 'GW';
        }
        else
        {
            document.getElementById('solar-slider').value = 5;
            document.getElementById('solar-value').innerHTML = 5 + 'GW';
            
            document.getElementById('wind-slider').value = 1.8;
            document.getElementById('wind-value').innerHTML = 1.8 + 'GW';
        }
        
    }
    
    
   function emptyFolder(folder) {
       $.ajax({
           url:'deletefolder.php',
           method:'POST',
           data:{folder:folder},
           success:function(r)
           {
               if(r==1)
               {
                   window.location ='index.php';
               }
           }
       });
    }
    
    
    
    
    async function getCSVColumnByName(csvUrl, columnName, isNumber = 1) {
        return new Promise((resolve, reject) => {
            Papa.parse(csvUrl, {
                download: true,
                header: true,
                skipEmptyLines: true,
                complete: function(results) {
                    if (results.errors.length > 0) {
                        reject(results.errors);
                    } else {
                        if (!results.meta.fields.includes(columnName)) {
                            reject(`Column "${columnName}" not found. Available: ${results.meta.fields.join(", ")}`);
                            return;
                        }
    
                        // process based on isNumber flag
                        const columnData = results.data.map(row => {
                            const value = row[columnName];
                            return isNumber ? parseFloat(value) : value;
                        });
    
                        resolve(columnData);
                    }
                }
            });
        });
    }



    // Function to calculate sum of a column from a CSV
    async function getCSVColumnSum(filePath, columnName) {
        const response = await fetch(filePath);
        const text = await response.text();
        const rows = text.trim().split("\n").map(row => row.split(","));
        const header = rows[0];
        const colIndex = header.indexOf(columnName);
    
        if (colIndex === -1) {
            throw new Error(`Column "${columnName}" not found in CSV`);
        }
    
        // Extract column values and convert to float
        const values = rows.slice(1).map(row => parseFloat(row[colIndex]) || 0);
    
        // Calculate sum
        const sum = values.reduce((acc, val) => acc + val, 0);
    
        return sum;
    }

    
    
    
    
    
    
    
   let timeSeriesChartInstance = null; // global variable for chart instance
    let monthlyTrendsChart = null;
    async function renderChartdaily() {
        if (timeSeriesChartInstance) {
            timeSeriesChartInstance.destroy();
        }
        renderChartMonthdaily();
        document.getElementById('montrendstitle').innerHTML= 'Daily Energy Trends And Renewable Share';
        const demandData = await getCSVColumnByName(
            'output/energy/Demand_DAILY_from_Hourly.csv',
            'demand_MWh_day'
        );
        const renewabledaily = await getCSVColumnByName(
            'output/energy/Renewables_DAILY_Generation.csv',
            're_MWh_day'
        );
        const netdemand = await getCSVColumnByName(
            'output/energy/Optimizer_DAILY.csv',
            'net_MWh_day'
        );
        const dates = await getCSVColumnByName(
            'output/energy/Demand_DAILY_from_Hourly.csv',
            'date',0
        );
    
        const ctx = document.getElementById('timeSeriesChart').getContext('2d');
        timeSeriesChartInstance = new Chart(ctx, {  // ✅ assign here
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Demand',
                        data: demandData,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Renewables',
                        data: renewabledaily,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Net Demand',
                        data: netdemand,
                        borderColor: '#1e293b',
                        borderDash: [5, 5],
                        tension: 0.4,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        title: {
                            display: true,
                            text: 'Megawatts (MW)'
                        }
                    }
                }
            }
        });
    }
    
    async function renderChartmonthly() {
        if (timeSeriesChartInstance) {
            timeSeriesChartInstance.destroy();
        }
    
        renderChartMonthmonthly();
        
        document.getElementById('montrendstitle').innerHTML= 'Monthly Energy Trends and Renewable Share';
        
        const demandData = await getCSVColumnByName(
            'output/energy/Demand_MONTHLY_after_Calibration.csv',
            'demand_TWh'
        );
        const renewabledaily = await getCSVColumnByName(
            'output/energy/Optimizer_MONTHLY.csv',
            'renewable_TWh'
        );
        const netdemand = await getCSVColumnByName(
            'output/energy/Optimizer_MONTHLY.csv',
            'net_demand_TWh'
        );
        const dates = await getCSVColumnByName(
            'output/energy/Demand_MONTHLY_after_Calibration.csv',
            'year_month',0
        );
        console.log(dates);
    
        const ctx = document.getElementById('timeSeriesChart').getContext('2d');
        timeSeriesChartInstance = new Chart(ctx, {  // ✅ assign here
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Demand',
                        data: demandData,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Renewables',
                        data: renewabledaily,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Net Demand',
                        data: netdemand,
                        borderColor: '#1e293b',
                        borderDash: [5, 5],
                        tension: 0.4,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                
                scales: {
                    y: {
                        beginAtZero: true,
                        min: 0,
                        max: 30, // suppose 0 se 50 TWh range dikhana hai
                        ticks: {
                            stepSize: 5, // har 5 TWh pe tick
                            callback: function(value) {
                                return value + " MWh";
                            }
                        },
                        title: {
                            display: true,
                            text: 'Energy (MWh)'
                        }
                    }
                }

            }
        });
    }
    // Function to get peakest or smallest value from a CSV column
    async function getCSVColumnPeak(filePath, columnName, isPeak = 1) {
        const response = await fetch(filePath);
        const text = await response.text();
        const rows = text.trim().split("\n").map(row => row.split(","));
        const header = rows[0];
        const colIndex = header.indexOf(columnName);
    
        if (colIndex === -1) {
            throw new Error(`Column "${columnName}" not found in CSV`);
        }
    
        // Extract numeric values
        const values = rows.slice(1).map(row => parseFloat(row[colIndex]) || 0);
    
        // Return peakest or smallest
        return isPeak ? Math.max(...values) : Math.min(...values);
    }
    // Function to count number of values in a specific column
    async function getCSVColumnCount(filePath, columnName) {
        const response = await fetch(filePath);
        const text = await response.text();
        const rows = text.trim().split("\n").map(row => row.split(","));
        const header = rows[0];
        const colIndex = header.indexOf(columnName);
    
        if (colIndex === -1) {
            throw new Error(`Column "${columnName}" not found in CSV`);
        }
    
        // Extract column values (ignoring header)
        const values = rows.slice(1).map(row => row[colIndex]);
    
        // Return count (ignores empty cells)
        return values.filter(val => val !== "").length;
    }

    
    
    async function cardsfun()
    {
        try {
            const totalDemand = await getCSVColumnSum(
                "output/energy/Demand_DAILY_from_Hourly.csv", 
                "demand_MWh_day"
            );
    
            // Card me set karo
            document.getElementById("totaldemandcard").innerHTML = 
                (totalDemand/1000000).toFixed(1) + ' <span class="text-sm">TWh</span>';
    
        } catch (err) {
            console.error("Error:", err.message);
        }
        
        try {
            const peakvalue = await getCSVColumnPeak(
                "output/energy/Demand_DAILY_from_Hourly.csv", 
                "demand_MWh_day",1
            );
    
            // Card me set karo
            document.getElementById("peakdemandcard").innerHTML = 
                peakvalue.toFixed(1) + ' <span class="text-sm">MWh</span>';
    
        } catch (err) {
            console.error("Error:", err.message);
        }
        
         try {
            const renewablesum = await getCSVColumnSum(
                "output/energy/Renewables_DAILY_Generation.csv", 
                "re_MWh_day"
            );
            const totaldemand = await getCSVColumnSum(
                "output/energy/Demand_DAILY_from_Hourly.csv", 
                "demand_MWh_day"
            );
            // Card me set karo
            document.getElementById("renewablepct").innerHTML = 
                ((renewablesum/totaldemand)*100).toFixed(1) + ' <span class="text-sm">%</span>';
    
        } catch (err) {
            console.error("Error:", err.message);
        }
        
        try {
            const co2avoided = await getCSVColumnSum(
                "output/energy/co2/Emissions_MONTHLY.csv", 
                "avoided_emissions_Mt"
            );
            // Card me set karo
            document.getElementById("coavoidedcard").innerHTML = 
                co2avoided.toFixed(1) + ' <span class="text-sm">Mt</span>';
            document.getElementById("coavoidedcard2").innerHTML = 
            co2avoided.toFixed(1) + ' <span class="text-sm">Mt</span>';
                
    
        } catch (err) {
            console.error("Error:", err.message);
        }
        
        
        try {
            const co2reduction = await getCSVColumnByName(
                "output/energy/co2/Emissions_KPIs.csv", 
                "Value"
            );
            // Card me set karo
            document.getElementById("coreductioncard").innerHTML = 
                co2reduction[3] + ' <span class="text-sm">%</span>';
            document.getElementById("reductiontxtins").innerHTML = 
            co2reduction[3] + '% reduction';
                
    
        } catch (err) {
            console.error("Error:", err.message);
        }
        
        try {
            const accuracycardtxt = await getCSVColumnSum(
                "output/energy/co2/Emissions_MONTHLY.csv", 
                "acc_hit_pct"
            );
            const accuracycolumncount = await getCSVColumnCount(
                "output/energy/co2/Emissions_MONTHLY.csv", 
                "acc_hit_pct"
            );
            
            // Card me set karo
            document.getElementById("accuracycardtxt").innerHTML = 
                (accuracycardtxt/accuracycolumncount).toFixed(1) + ' <span class="text-sm">%</span>';
                
    
        } catch (err) {
            console.error("Error:", err.message);
        }
        
        
    }
    
    cardsfun();
    //Pie chart 
    function piechart()
    {
          try {
                // Energy Mix Chart
                const energyMixCtx = document.getElementById('energyMixChart').getContext('2d');
                const energyMixChart = new Chart(energyMixCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Solar', 'Wind', 'Hydro', 'Natural Gas', 'Coal', 'Nuclear'],
                        datasets: [{
                            data: [19,3, 26, 21, 16, 14],
                            backgroundColor: [
                                '#fbbf24',
                                '#0ea5e9',
                                '#06b6d4',
                                '#ef4444',
                                '#57534e',
                                '#84cc16'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
                    
        
            } catch (err) {
                console.error("Error:", err.message);
            }
    }
    
    piechart();
    
    async function updatesenerioinputs()
    {
         const solar = await getCSVColumnByName('output/energy/co2/Scenario_Impact.csv','solar_GW');
         const wind = await getCSVColumnByName('output/energy/co2/Scenario_Impact.csv','wind_GW');
        
        document.getElementById('solar-slider').value = solar[0];
        document.getElementById('solar-value').innerHTML = solar[0] + 'GW';
        
        document.getElementById('wind-slider').value = wind[0];
        document.getElementById('wind-value').innerHTML = wind[0] + 'GW';
        
    }
    updatesenerioinputs();
    
    
    // Avoided CO₂ Chart
    async function renderAvoidedCo2Chart()
    {
        try {
            const dataavoided = await getCSVColumnByName(
                'output/energy/co2/Emissions_MONTHLY.csv',
                'avoided_emissions_Mt'
            );
            const date = await getCSVColumnByName(
                'output/energy/co2/Emissions_MONTHLY.csv',
                'year_month',0
            );
            
            // Avoided CO₂ Chart
            const avoidedCo2Ctx = document.getElementById('avoidedCo2Chart').getContext('2d');
            const avoidedCo2Chart = new Chart(avoidedCo2Ctx, {
                type: 'bar',
                data: {
                    labels: date,
                    datasets: [{
                        label: 'Avoided CO₂',
                        data: dataavoided,
                        backgroundColor: '#10b981'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'CO₂ Avoided (Mt)'
                            }
                        }
                    }
                }
            });
                
    
        } catch (err) {
            console.error("Error:", err.message);
        }
    }
    renderAvoidedCo2Chart();

    
    
    function updateScenarioImpact(renewableShare, co2Reduction, peakDemandReduction) {
        // Update text values
        document.querySelector("#renewable-share-value").textContent = `${renewableShare}%`;
        document.querySelector("#co2-reduction-value").textContent = `${co2Reduction}%`;
        document.querySelector("#peak-demand-value").textContent = `${peakDemandReduction} MW`;
    
        // Update bar widths
        document.querySelector("#renewable-share-bar").style.width = renewableShare + "%";
        document.querySelector("#co2-reduction-bar").style.width = co2Reduction + "%";
    }

    
   async function loadScenarioImpact() {
        try {
            const renewablesum = await getCSVColumnSum(
                "output/energy/Renewables_DAILY_Generation.csv", 
                "re_MWh_day"
            );
            const totaldemand = await getCSVColumnSum(
                "output/energy/Demand_DAILY_from_Hourly.csv", 
                "demand_MWh_day"
            );
                
            
                
            const renewableShare = (((totaldemand-(totaldemand-(renewablesum)))/totaldemand)*100).toFixed(1);
    
            const co2Reduction = await getCSVColumnByName(
                "output/energy/co2/Emissions_KPIs.csv", 
                "Value"
            );
    
            const peakDemandReduction = await getCSVColumnByName(
                'output/energy/co2/Scenario_Impact.csv',
                'Peak_Demand_Reduction_MW'
            );
            // ✅ Now pass the numbers
            updateScenarioImpact(renewableShare, co2Reduction[3], peakDemandReduction[0]);
    
        } catch (err) {
            console.error("Error loading scenario impact:", err);
        }
    }
    
    // Call it
    loadScenarioImpact();

    
    
    // default render on page load
    renderChartdaily();

    async function renderChartMonthdaily() {
            if (monthlyTrendsChart) {
                monthlyTrendsChart.destroy();
            }
        
            const solardata = await getCSVColumnByName(
                'output/energy/Optimizer_DAILY.csv',
                'solar_MWh_day'
            );
            const winddata = await getCSVColumnByName(
                'output/energy/Optimizer_DAILY.csv',
                'wind_MWh_day'
            );
            const netdemand = await getCSVColumnByName(
                'output/energy/Optimizer_DAILY.csv',
                'net_MWh_day'
            );
            const renewablesharedata = await getCSVColumnByName(
                'output/energy/Optimizer_DAILY.csv',
                're_share_day_pct'
            );
            const dates = await getCSVColumnByName(
                'output/energy/Optimizer_DAILY.csv',
                'date',0
            );
        
            const monthlyTrendsCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
            monthlyTrendsChart = new Chart(monthlyTrendsCtx, {
                type: 'bar',
                data: {
                    labels: dates,
                    datasets: [
                        {
                            label: 'Solar',
                            data: solardata,
                            backgroundColor: '#fbbf24',
                            stack: 'Stack 0'
                        },
                        {
                            label: 'Wind',
                            data: winddata,
                            backgroundColor: '#0ea5e9',
                            stack: 'Stack 0'
                        },
                        {
                            label: 'Net Demand',
                            data: netdemand,
                            backgroundColor: '#9ca3af',
                            stack: 'Stack 1'
                        },
                        {
                            label: 'Renewable Share',
                            data: renewablesharedata,
                            type: 'line',
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            yAxisID: 'y1',
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Energy (MWh)'
                            }
                        },
                        y1: {
                            position: 'right',
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Renewable Share (%)'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        }

    async function renderChartMonthmonthly() {
            if (monthlyTrendsChart) {
                monthlyTrendsChart.destroy();
            }
        
            const solardata = await getCSVColumnByName(
                'output/energy/Optimizer_MONTHLY.csv',
                'solar_TWh'
            );
            const winddata = await getCSVColumnByName(
                'output/energy/Optimizer_MONTHLY.csv',
                'wind_TWh'
            );
            const netdemand = await getCSVColumnByName(
                'output/energy/Optimizer_MONTHLY.csv',
                'net_demand_TWh'
            );
            const renewablesharedata = await getCSVColumnByName(
                'output/energy/Optimizer_MONTHLY.csv',
                'renewable_share_pct'
            );
            const dates = await getCSVColumnByName(
                'output/energy/Optimizer_MONTHLY.csv',
                'year_month',0
            );
        
            const monthlyTrendsCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
            monthlyTrendsChart = new Chart(monthlyTrendsCtx, {
                type: 'bar',
                data: {
                    labels: dates,
                    datasets: [
                        {
                            label: 'Solar',
                            data: solardata,
                            backgroundColor: '#fbbf24',
                            stack: 'Stack 0'
                        },
                        {
                            label: 'Wind',
                            data: winddata,
                            backgroundColor: '#0ea5e9',
                            stack: 'Stack 0'
                        },
                        {
                            label: 'Net Demand',
                            data: netdemand,
                            backgroundColor: '#9ca3af',
                            stack: 'Stack 1'
                        },
                        {
                            label: 'Renewable Share',
                            data: renewablesharedata,
                            type: 'line',
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            yAxisID: 'y1',
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Energy (MWh)'
                            }
                        },
                        y1: {
                            position: 'right',
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Renewable Share (%)'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        }
    renderChartdaily();
    renderChartMonthdaily();



    
        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
          
            
            
            
            
            
            // Slider functionality
            const solarSlider = document.getElementById('solar-slider');
            const windSlider = document.getElementById('wind-slider');
            const solarValue = document.getElementById('solar-value');
            const windValue = document.getElementById('wind-value');
            
            solarSlider.addEventListener('input', function() {
                solarValue.textContent = this.value + ' GW';
            });
            
            windSlider.addEventListener('input', function() {
                windValue.textContent = this.value + ' GW';
            });
            
            // Toggle buttons functionality
            const toggleButtons = document.querySelectorAll('.toggle-btn');
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    toggleButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                });
            });
            
            // Modal functionality
            const forecastBtn = document.getElementById('forecast-btn');
            const forecastModal = document.getElementById('forecast-modal');
            const closeModal = document.getElementById('close-modal');
            const cancelBtn = document.getElementById('cancel-btn');
            const forecastForm = document.getElementById('forecast-form');
            const demandFile = document.getElementById('demand-file');
            const renewablesFile = document.getElementById('renewables-file');
            const demandFileName = document.getElementById('demand-file-name');
            const renewablesFileName = document.getElementById('renewables-file-name');
            
            // Open modal
            forecastBtn.addEventListener('click', function() {
                forecastModal.style.display = 'flex';
            });
            
            // Close modal
            function closeForecastModal() {
                forecastModal.style.display = 'none';
            }
            
            closeModal.addEventListener('click', closeForecastModal);
            cancelBtn.addEventListener('click', closeForecastModal);
            
            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === forecastModal) {
                    closeForecastModal();
                }
            });
            
            // File input functionality
            demandFile.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    demandFileName.textContent = 'Selected: ' + e.target.files[0].name;
                } else {
                    demandFileName.textContent = '';
                }
            });
            
            renewablesFile.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    renewablesFileName.textContent = 'Selected: ' + e.target.files[0].name;
                } else {
                    renewablesFileName.textContent = '';
                }
            });
            
            // Form submission
            forecastForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Validate that files are selected
                if (demandFile.files.length === 0 || renewablesFile.files.length === 0) {
                    alert('Please select both demand and renewables files.');
                    return;
                }
                
                // Process the files (in a real app, you would upload and process them)
                console.log('Demand file:', demandFile.files[0].name);
                console.log('Renewables file:', renewablesFile.files[0].name);
                
                // Close modal and show success message
                closeForecastModal();
                alert('Forecast data uploaded successfully! The dashboard will update with new predictions.');
                
                // In a real application, you would update the charts with the new data
                // For this demo, we'll just simulate a small change
                timeSeriesChart.data.datasets[0].data = [22500, 20500, 21500, 25500, 28500, 29500, 30200, 27500];
                timeSeriesChart.update();
            });
        });
        
        
        function savefile()
        {
            var forecastPeriod = document.getElementById('forecaste_file').value;
                
            // Check if file is selected
            var demandFile = document.getElementById('demand-file').files[0];
            if (!demandFile) {
                alert('Please select a CSV file first!');
                return;
            }
            
            // Create FormData object
            var formData = new FormData();
            formData.append('demandFile', demandFile);
            formData.append('forecastPeriod', forecastPeriod);
            
            // Show loading state
            var btn = document.getElementById('forecastesavebtn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;

            
            // AJAX request
            $.ajax({
                url: 'save.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    $('button[type="submit"]').html('Save').prop('disabled', false);
                    
                    if (response.success) {
                        if(response.status == 1)
                        {
                            var btn = document.getElementById('forecastesavebtn');
                            btn.innerHTML = 'Save';
                            btn.disabled = false;
                            $('#forecast-modal').hide();
                            // Success - show results in modal
                            if(forecastPeriod == 'Daily')
                            {
                                resultmodalshow('daily');
                            }
                            else if(forecastPeriod == 'Monthly')
                            {
                                resultmodalshow('monthly');   
                            }
                        }
                        
                    } else {
                       alert('Some Error Occure');
                    }
                },
                error: function(xhr, status, error) {
                    $('button[type="submit"]').html('Save').prop('disabled', false);
                    alert('Request failed: ' + error);
                }
            });
            
            
            // Modal close handlers
            $('#close-modal, #cancel-btn').on('click', function() {
                $('#forecast-modal').hide();
                resetForm();
            });    
        }
        // Function to show results in modal
        function resultmodalshow(status) {
            
            
            if(status == 'daily')
            {
                document.querySelector("#simpleModal img").src = 'output/daily/daily_forecast_plot.png';
    
                // Update download button action
                document.querySelector("#simpleModal button:first-child")
                  .setAttribute("onclick", `downloadFile('output/daily/daily_forecast.csv')`);
            }
            else if(status == 'monthly')
            {
                 document.querySelector("#simpleModal img").src = 'output/monthly/monthly_forecast_overlay_plot.png';
    
                // Update download button action
                document.querySelector("#simpleModal button:first-child")
                  .setAttribute("onclick", `downloadFile('output/monthly/display_forecast_2024-25.csv')`);
            }
          document.getElementById('simpleModal').classList.remove('hidden');
        }
        
         function closeSimpleModal() {
            document.getElementById('simpleModal').classList.add('hidden');
         }
        
        // Download file function
        function downloadFile(filePath) {
            window.open(filePath, '_blank');
        }
        
        // Close modal function
        function closeModal() {
            $('#forecast-modal').hide();
        }
        
        // Reset form function
        function resetForm() {
            // Reload the form (you might want to restore original form HTML)
            location.reload(); // Simple solution - or you can reset form elements
        }
        
        
        
        
        
        function recalculatefun()
        {
            document.getElementById('recalculatebtn').innerHTML = 'Loading...';
            document.getElementById('recalculatebtn').desable = true;
            $.ajax({
                url:'energy.php',
                method:'POST',
                data:{emission:document.getElementById("emissiondd").value,solar_capacity:(document.getElementById("solar-slider").value)*1000,wind_capacity:(document.getElementById("wind-slider").value)*1000},
                success:async function(r){
                    
                    await renderChartdaily();
                    
                    await renderChartMonthdaily();
                    
                    await renderAvoidedCo2Chart();
                    
                    await cardsfun();
                    
                    await loadScenarioImpact();
                    
                    document.getElementById('recalculatebtn').innerHTML = 'Recalculate Scenario';
                    document.getElementById('recalculatebtn').desable = false;
                }
            });
        }
        
        
        
        
        
        
        // Function to open the modal
        function openEnergyModal() {
            document.getElementById('energy-modal').classList.remove('hidden');
        }
        
        // Function to close the modal
        function closeEnergyModal() {
            document.getElementById('energy-modal').classList.add('hidden');
        }
        
        // Event listeners for modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Close modal when clicking the close button
            document.getElementById('close-energy-modal').addEventListener('click', closeEnergyModal);
            
            // Close modal when clicking the cancel button
            document.getElementById('cancel-energy-btn').addEventListener('click', closeEnergyModal);
            
            // Close modal when clicking outside the modal content
            document.getElementById('energy-modal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeEnergyModal();
                }
            });
            
            // Save button functionality
            document.getElementById('save-energy-btn').addEventListener('click', async function() {
                await validateAndSubmitEnergyForm();
                
            });
            
            // File input functionality for all three uploaders
            const fileInputs = [
                { input: 'demand-file', display: 'demand-file-name' },
                { input: 'demand-file', display: 'demand-file-name-main' },
                { input: 'renewables-file', display: 'renewables-file-name' },
                { input: 'energy-file', display: 'energy-file-name' }
            ];
            
            fileInputs.forEach(item => {
                const input = document.getElementById(item.input);
                const display = document.getElementById(item.display);
                
                input.addEventListener('change', function() {
                    console.log(this.files.length);
                    if (this.files.length > 0) {
                        console.log(display);
                        display.textContent = this.files[0].name;
                    } else {
                        display.textContent = '';
                    }
                });
            });
        });
        
        
        
        
        
        
        
        
        function updateemission()
        {
            document.getElementById("coreductioncard").innerHTML = 'Loading...';
            $.ajax({
                url:'energy.php',
                method:'POST',
                cache:false,
                data:{emission:document.getElementById('emissiondd').value,solar_capacity:(document.getElementById("solar-slider").value)*1000,wind_capacity:(document.getElementById("wind-slider").value)*1000},
                success:function(r)
                {
                    
                        (async () => {
                            try {
                                const co2reduction = await getCSVColumnByName(
                                    "output/energy/co2/Emissions_KPIs.csv", 
                                    "Value"
                                );
                                // Card me set karo
                                document.getElementById("coreductioncard").innerHTML = 
                                    co2reduction[3] + ' <span class="text-sm">%</span>';
                                document.getElementById("reductiontxtins").innerHTML = 
                                co2reduction[3] + '% reduction';
                                    
                        
                            } catch (err) {
                                console.error("Error:", err.message);
                            }
                        })();
                    
                }
                
            });
        }
        
        
        
        function validateAndSubmitEnergyForm() {
            // Get all file inputs
            const demandFile = document.getElementById('demand-file');
            const renewablesFile = document.getElementById('renewables-file');
            const energyFile = document.getElementById('energy-file');
            
            // Array to track missing files
            const missingFiles = [];
            
            // Check each file individually
            if (!demandFile.files[0]) {
                missingFiles.push('Demand Data CSV');
                document.getElementById('demand-file').parentElement.classList.add('border-red-500');
            } else {
                document.getElementById('demand-file').parentElement.classList.remove('border-red-500');
            }
            
            if (!renewablesFile.files[0]) {
                missingFiles.push('Renewables Data CSV');
                document.getElementById('renewables-file').parentElement.classList.add('border-red-500');
            } else {
                document.getElementById('renewables-file').parentElement.classList.remove('border-red-500');
            }
            
            if (!energyFile.files[0]) {
                missingFiles.push('Energy Data CSV');
                document.getElementById('energy-file').parentElement.classList.add('border-red-500');
            } else {
                document.getElementById('energy-file').parentElement.classList.remove('border-red-500');
            }
            
            // If any files are missing, show error and return
            if (missingFiles.length > 0) {
                alert(`Please upload the following files:\n• ${missingFiles.join('\n• ')}`);
                return false;
            }
            
            // Validate file types (optional - additional validation)
            const files = [demandFile.files[0], renewablesFile.files[0], energyFile.files[0]];
            const invalidFiles = files.filter(file => {
                const extension = file.name.split('.').pop().toLowerCase();
                return extension !== 'csv';
            });
            
            if (invalidFiles.length > 0) {
                alert('Please upload only CSV files.');
                return false;
            }
            
            // If validation passes, submit the form
            return submitEnergyData();
        }
        
        function submitEnergyData() {
            const formData = new FormData();
            
            // Append files
            formData.append('demand_file', document.getElementById('demand-file').files[0]);
            formData.append('renewables_file', document.getElementById('renewables-file').files[0]);
            formData.append('energy_file', document.getElementById('energy-file').files[0]);
            
            // Show loading state
            const saveBtn = document.getElementById('save-energy-btn');
            const originalText = saveBtn.textContent;
            saveBtn.textContent = 'Uploading...';
            saveBtn.disabled = true;
            
            // Send to server using jQuery AJAX
            $.ajax({
                url: 'energy.php',
                type: 'POST',
                data: formData,
                processData: false,  // Important for file uploads
                contentType: false,  // Important for file uploads
                dataType: 'json',
                success: async function(data) {
                    if (data.success) {
                        await alert('Files uploaded successfully!');
                        closeEnergyModal();
                        resetEnergyForm();
                        window.location='index.php';
                    } else {
                        alert('Upload failed: ' + (data.message || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    alert('Network error. Please try again.');
                },
                complete: function() {
                    // Reset button state
                    saveBtn.textContent = originalText;
                    saveBtn.disabled = false;
                }
            });
            
            return false;
        }
        
        function resetEnergyForm() {
            document.getElementById('energy-form').reset();
            document.getElementById('demand-file-name').textContent = '';
            document.getElementById('renewables-file-name').textContent = '';
            document.getElementById('energy-file-name').textContent = '';
        }
        
        // Add this CSS for error states
        const style = document.createElement('style');
        style.textContent = `
            .border-red-500 {
                border-color: #ef4444 !important;
            }
        `;
        document.head.appendChild(style);
        
        
    </script>
</body>
</html> 