<h2>Understand the topic</h2>
<p>Geolocation requests the device location with user permission in an allowed secure context. Ask only when the visitor performs an action that needs location and explain the purpose. getCurrentPosition supplies coordinates through a success callback and reports failure through an error callback. Accuracy varies; a coordinate estimate is not proof of an exact address.</p>
<h2>Worked example</h2>
<pre><code>if (&quot;geolocation&quot; in navigator) {
  navigator.geolocation.getCurrentPosition(
    ({ coords }) =&gt; console.log(coords.latitude, coords.longitude, coords.accuracy),
    (error) =&gt; console.log(&quot;Location unavailable:&quot;, error.message),
    { timeout: 10000, maximumAge: 60000 }
  );
}</code></pre>
<p>Run this from a deliberate user action on your own HTTPS page or permitted local development context. The course preview sandbox intentionally does not request location permission.</p>
<h2>Practice</h2>
<p>Explain how the interface should behave if the visitor denies permission.</p>
<details><summary>Show a suggested answer</summary><pre><code>Show a clear message and allow manual location entry. Do not repeatedly prompt or prevent unrelated tasks.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not silently collect location on page load or assume sandboxed iframes have permission to use the API.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
