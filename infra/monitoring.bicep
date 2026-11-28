// S4-07 Production monitoring and alerts for MovieApplication (Group 5).
// Deployed into rg-movieapp-g5 by the Deploy_Monitoring stage of azure-pipelines.yml
// (run the pipeline manually with deployMonitoring = true). Re-running it is safe: every
// resource has a fixed name, so a second deployment only updates what changed.
//
// Why platform metrics and diagnostic logs instead of the Application Insights agent:
// App Service's codeless Application Insights agent does not support PHP. The same signals
// come from the App Service itself: HTTP 5xx and response-time metrics, the HTTP access log
// and the container's stderr (Laravel logs there with LOG_CHANNEL=stderr). Application Insights
// is still used for the availability tests and as the home of the dashboard charts.

@description('Azure region of the monitoring resources. Defaults to the resource group region.')
param location string = resourceGroup().location

@description('Website names (App Service) to monitor.')
param productionAppName string = 'movieapp-g5-prod'
param stagingAppName string = 'movieapp-g5-staging'

@description('Comma-separated e-mail addresses of the team, who receive every alert.')
param alertEmails string

@description('Days of log history kept in Log Analytics (30 stays inside the free allowance).')
param retentionInDays int = 30

var emails = filter(map(split(alertEmails, ','), e => trim(e)), e => !empty(e))
var apps = [
  { key: 'prod', name: productionAppName, label: 'Production' }
  { key: 'staging', name: stagingAppName, label: 'Staging' }
]
// Three probe locations: Amsterdam, Paris, London.
var testLocations = [
  { Id: 'emea-nl-ams-azr' }
  { Id: 'emea-fr-pra-edge' }
  { Id: 'emea-gb-db3-azr' }
]

resource workspace 'Microsoft.OperationalInsights/workspaces@2022-10-01' = {
  name: 'law-movieapp-g5'
  location: location
  properties: {
    sku: { name: 'PerGB2018' }
    retentionInDays: retentionInDays
    workspaceCapping: { dailyQuotaGb: 1 } // NFR-1: stay inside the free monthly allowance.
  }
}

resource insights 'Microsoft.Insights/components@2020-02-02' = {
  name: 'ai-movieapp-g5'
  location: location
  kind: 'web'
  properties: {
    Application_Type: 'web'
    WorkspaceResourceId: workspace.id
    RetentionInDays: retentionInDays
  }
}

resource sites 'Microsoft.Web/sites@2023-12-01' existing = [for app in apps: {
  name: app.name
}]

// FR-1, US-2: HTTP access log, console (stderr) log and platform metrics go to Log Analytics.
resource diagnostics 'Microsoft.Insights/diagnosticSettings@2021-05-01-preview' = [for (app, i) in apps: {
  name: 'to-law-movieapp-g5'
  scope: sites[i]
  properties: {
    workspaceId: workspace.id
    logs: [
      { category: 'AppServiceHTTPLogs', enabled: true }
      { category: 'AppServiceConsoleLogs', enabled: true }
      { category: 'AppServicePlatformLogs', enabled: true }
    ]
    metrics: [
      { category: 'AllMetrics', enabled: true }
    ]
  }
}]

// FR-2: /up every 5 minutes from 3 locations.
resource availabilityTests 'Microsoft.Insights/webtests@2022-06-15' = [for (app, i) in apps: {
  name: 'up-${app.key}'
  location: location
  kind: 'standard'
  tags: {
    'hidden-link:${insights.id}': 'Resource'
  }
  properties: {
    SyntheticMonitorId: 'up-${app.key}'
    Name: '${app.label} /up'
    Enabled: true
    Frequency: 300
    Timeout: 30
    Kind: 'standard'
    RetryEnabled: true
    Locations: testLocations
    Request: {
      RequestUrl: 'https://${sites[i].properties.defaultHostName}/up'
      HttpVerb: 'GET'
      ParseDependentRequests: false
    }
    ValidationRules: {
      ExpectedHttpStatusCode: 200
      SSLCheck: true
      SSLCertRemainingLifetimeCheck: 7
    }
  }
}]

// FR-3: one e-mail per teammate.
resource actionGroup 'Microsoft.Insights/actionGroups@2023-01-01' = {
  name: 'ag-movieapp-team'
  location: 'global'
  properties: {
    groupShortName: 'movieapp-g5'
    enabled: true
    emailReceivers: [for (email, i) in emails: {
      name: 'member-${i + 1}'
      emailAddress: email
      useCommonAlertSchema: true
    }]
  }
}

// FR-4 (1): the site is down — /up fails from at least one location for 10 minutes.
resource downAlerts 'Microsoft.Insights/metricAlerts@2018-03-01' = [for (app, i) in apps: {
  name: 'alert-${app.key}-down'
  location: 'global'
  properties: {
    description: '${app.label}: /up is failing. Runbook: docs/runbook.md#app-down'
    severity: 1
    enabled: true
    scopes: [ availabilityTests[i].id, insights.id ]
    evaluationFrequency: 'PT1M'
    windowSize: 'PT10M'
    criteria: {
      'odata.type': 'Microsoft.Azure.Monitor.WebtestLocationAvailabilityCriteria'
      webTestId: availabilityTests[i].id
      componentId: insights.id
      failedLocationCount: 1
    }
    actions: [ { actionGroupId: actionGroup.id } ]
  }
}]

// FR-4 (2): more than 10 HTTP 5xx answers in 5 minutes.
resource errorAlerts 'Microsoft.Insights/metricAlerts@2018-03-01' = [for (app, i) in apps: {
  name: 'alert-${app.key}-5xx'
  location: 'global'
  properties: {
    description: '${app.label}: more than 10 server errors in 5 minutes. Runbook: docs/runbook.md#server-errors'
    severity: 2
    enabled: true
    scopes: [ sites[i].id ]
    evaluationFrequency: 'PT1M'
    windowSize: 'PT5M'
    criteria: {
      'odata.type': 'Microsoft.Azure.Monitor.SingleResourceMultipleMetricCriteria'
      allOf: [
        {
          criterionType: 'StaticThresholdCriterion'
          name: 'http5xx'
          metricNamespace: 'Microsoft.Web/sites'
          metricName: 'Http5xx'
          operator: 'GreaterThan'
          threshold: 10
          timeAggregation: 'Total'
        }
      ]
    }
    actions: [ { actionGroupId: actionGroup.id } ]
  }
}]

// FR-4 (3): average response time above 3 seconds for 10 minutes.
resource slowAlerts 'Microsoft.Insights/metricAlerts@2018-03-01' = [for (app, i) in apps: {
  name: 'alert-${app.key}-slow'
  location: 'global'
  properties: {
    description: '${app.label}: average response time above 3 s for 10 minutes. Runbook: docs/runbook.md#slow-responses'
    severity: 3
    enabled: true
    scopes: [ sites[i].id ]
    evaluationFrequency: 'PT5M'
    windowSize: 'PT10M'
    criteria: {
      'odata.type': 'Microsoft.Azure.Monitor.SingleResourceMultipleMetricCriteria'
      allOf: [
        {
          criterionType: 'StaticThresholdCriterion'
          name: 'responseTime'
          metricNamespace: 'Microsoft.Web/sites'
          metricName: 'HttpResponseTime'
          operator: 'GreaterThan'
          threshold: 3
          timeAggregation: 'Average'
        }
      ]
    }
    actions: [ { actionGroupId: actionGroup.id } ]
  }
}]

// FR-4 (4), FR-5: more than 20 «TMDB request failed» log lines in 10 minutes, per site.
resource tmdbAlert 'Microsoft.Insights/scheduledQueryRules@2023-03-15-preview' = {
  name: 'alert-tmdb-failures'
  location: location
  properties: {
    displayName: 'TMDB failures'
    description: 'More than 20 failed TMDB calls in 10 minutes. Runbook: docs/runbook.md#tmdb-failures'
    severity: 2
    enabled: true
    scopes: [ workspace.id ]
    evaluationFrequency: 'PT5M'
    windowSize: 'PT10M'
    criteria: {
      allOf: [
        {
          query: 'AppServiceConsoleLogs\n| where ResultDescription has "TMDB request failed"\n| extend Site = tostring(split(_ResourceId, "/")[8])\n| summarize Failures = count() by Site'
          timeAggregation: 'Total'
          metricMeasureColumn: 'Failures'
          dimensions: [
            { name: 'Site', operator: 'Include', values: [ '*' ] }
          ]
          operator: 'GreaterThan'
          threshold: 20
          failingPeriods: {
            numberOfEvaluationPeriods: 1
            minFailingPeriodsToAlert: 1
          }
        }
      ]
    }
    actions: {
      actionGroups: [ actionGroup.id ]
    }
  }
}

output applicationInsightsName string = insights.name
output workspaceName string = workspace.name
output actionGroupName string = actionGroup.name
